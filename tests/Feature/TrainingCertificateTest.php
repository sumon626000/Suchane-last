<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use App\Support\CertificatePdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\ExecutableFinder;
use Tests\TestCase;

class TrainingCertificateTest extends TestCase
{
    use CreatesEbtIntake, RefreshDatabase;

    public function test_manual_issue_verification_showcase_and_private_uploaded_pdf_replacement(): void
    {
        Storage::fake('local');
        $intake = $this->intake();
        $this->office();
        $fields = ['holder_id' => $intake['student']->id, 'course_id' => $intake['course'], 'confirm_completion' => '1'];
        $this->get(route('office.certificates.index'))->assertOk()->assertSeeText('Issue a certificate manually');
        $this->postJson(route('office.certificates.store'), array_replace($fields, ['confirm_completion' => '0']))
            ->assertUnprocessable()->assertJsonValidationErrors('confirm_completion');
        $this->post(route('office.certificates.store'), $fields)->assertRedirect();
        $this->post(route('office.certificates.store'), $fields)->assertRedirect();
        $this->assertDatabaseCount('certificates', 1);
        $this->assertDatabaseCount('notification_deliveries', 1);
        $certificate = DB::table('certificates')->sole();
        $url = route('office.certificates.upload', $certificate->id);
        $this->postJson($url, ['pdf_file' => UploadedFile::fake()->createWithContent('broken.pdf', '%PDF-1.6 hello')])
            ->assertUnprocessable()->assertJsonValidationErrors('pdf_file');
        $first = $this->pdf('first');
        $last = $this->pdf('replacement');
        $this->post($url, ['pdf_file' => UploadedFile::fake()->createWithContent('first.pdf', $first)])->assertRedirect();
        $old = DB::table('certificates')->value('pdf_storage_key');
        $this->post($url, ['pdf_file' => UploadedFile::fake()->createWithContent('last.pdf', $last)])->assertRedirect();
        Storage::disk('local')->assertMissing($old);
        $current = DB::table('certificates')->value('pdf_storage_key');
        $this->assertStringNotContainsString('%PDF', Storage::disk('local')->get($current));
        $this->put(route('office.certificates.showcase', $certificate->id), ['featured' => true])->assertRedirect();
        $this->get(route('portal.section', 'certificate-showcase'))->assertOk()->assertSee($certificate->certificate_number)
            ->assertDontSeeText($intake['student']->name);
        $this->get(route('verify.code', $certificate->certificate_number))->assertOk()->assertSeeText('Certificate is valid')
            ->assertDontSeeText($intake['student']->name);
        $this->post(route('verify.post'), ['code' => $certificate->verification_code])->assertOk()->assertSeeText('Sample course');
        $other = $this->ebtStudent($intake['branch']);
        $this->withStudent($other);
        $download = route('certificate.pdf', $certificate->certificate_number);
        $this->assertNotSame($old, $current);
        Auth::guard('office')->logout();
        $this->get($download)->assertNotFound();
        $this->withStudent($intake['student']);
        $this->get(route('certificate.show', $certificate->certificate_number))->assertOk()->assertSeeText($intake['student']->name)->assertSee('data:image/png;base64,');
        $response = $this->get($download)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame($last, $response->getContent());

        DB::table('certificates')->where('id', $certificate->id)->update(['status' => 'revoked', 'revoked_at' => now()]);
        $this->get(route('verify.code', $certificate->verification_code))->assertOk()->assertSeeText('Certificate is no longer valid');
        $this->get($download)->assertNotFound();
    }

    public function test_bulk_issuance_accepts_only_selected_approved_students_and_is_idempotent(): void
    {
        $intake = $this->intake();
        $student = $intake['student'];
        $approved = Application::factory()->forOffering($intake['offering'], $intake['session'], $intake['version'])
            ->create(['applicant_id' => $student->id, 'status' => 'approved', 'submitted_at' => now()]);
        $pending = Application::factory()->forOffering($intake['offering'], $intake['session'], $intake['version'])
            ->create(['applicant_id' => $this->ebtStudent($intake['branch'])->id, 'status' => 'pending', 'submitted_at' => now()]);
        $this->office();
        $url = route('office.certificates.auto');
        $this->postJson($url, ['applications' => [$approved->id, $pending->id], 'confirm_completion' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('applications');
        $this->assertDatabaseCount('certificates', 0);
        $this->post($url, ['applications' => [$approved->id], 'confirm_completion' => true])->assertRedirect();
        $this->post($url, ['applications' => [$approved->id], 'confirm_completion' => true])->assertRedirect();
        $this->assertDatabaseCount('certificates', 1);
        $certificate = DB::table('certificates')->sole();
        $this->assertSame($approved->id, $certificate->application_id);
        $this->assertDatabaseHas('notification_deliveries', ['event_code' => 'certificate', 'recipient_user_id' => $student->id]);
        $this->withStudent($student)->get(route('account.dashboard'))->assertOk()
            ->assertSee(route('certificate.show', $certificate->certificate_number))
            ->assertSee(route('certificate.pdf', $certificate->certificate_number))
            ->assertSee(route('verify.code', $certificate->verification_code));
    }

    public function test_generated_pdf_uses_the_bundled_bengali_font_and_a_download_cache_when_chromium_is_available(): void
    {
        $finder = new ExecutableFinder;
        if (! config('services.certificate_pdf.chromium') && ! is_file('C:/Program Files/Google/Chrome/Application/chrome.exe')
            && ! $finder->find('chromium') && ! $finder->find('google-chrome')) {
            $this->markTestSkipped('A local Chromium renderer is required for this PDF integration test.');
        }
        Storage::fake('local');
        $intake = $this->intake();
        $this->office();
        $intake['student']->forceFill(['name' => 'বাংলা সনদ পরীক্ষার্থী'])->save();
        $this->post(route('office.certificates.store'), [
            'holder_id' => $intake['student']->id, 'course_id' => $intake['course'], 'confirm_completion' => 1,
        ])->assertRedirect();
        $certificate = DB::table('certificates')->sole();
        $this->withStudent($intake['student'])->withSession(['preferred_language' => 'bn']);
        $layout = $this->get(route('certificate.show', $certificate->certificate_number))->assertOk();
        $layout->assertSeeText('বাংলা সনদ পরীক্ষার্থী');
        $response = $this->get(route('certificate.pdf', $certificate->certificate_number))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('NotoSansBengali', $pdf);
        Storage::disk('local')->assertExists('certificates/generated/'.$certificate->id.'-bn.enc');
        $this->assertSame($pdf, app(CertificatePdf::class)->content($certificate));
    }

    private function office(): void
    {
        $admin = User::factory()->create()->forceFill(['office_mfa_secret' => 'TEST', 'office_mfa_last_step' => 5]);
        $admin->save();
        DB::table('role_user')->insert(['user_id' => $admin->id, 'role_id' => DB::table('roles')->where('code', 'admin')->value('id')]);
        $this->actingAs($admin->refresh(), 'office')->withSession(['office_auth_version' => $admin->auth_version, 'preferred_language' => 'en']);
    }

    private function withStudent(User $student): self
    {
        return $this->actingAs($student, 'web')->withSession(['web_auth_version' => $student->auth_version, 'preferred_language' => 'en']);
    }

    private function pdf(string $label): string
    {
        $contents = "%PDF-1.4\n% ".$label."\n";
        $offset = strlen($contents);
        $contents .= "1 0 obj\n<< /Type /Catalog >>\nendobj\n";
        $xref = strlen($contents);

        return $contents."xref\n0 2\n0000000000 65535 f \n".sprintf('%010d', $offset)." 00000 n \ntrailer\n<< /Size 2 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }
}
