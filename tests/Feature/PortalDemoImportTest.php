<?php

namespace Tests\Feature;

use App\Models\PortalEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalDemoImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_import_loads_public_entries_once_in_local_mode(): void
    {
        $this->app->instance('env', 'local');
        Storage::fake('portal_media');
        $file = UploadedFile::fake()->image('approved.jpg', 120, 120);
        Http::fake(['https://suchana.bd/*' => Http::response(file_get_contents($file->getPathname()))]);

        $this->artisan('portal:import-demo')->assertSuccessful();
        $this->artisan('portal:import-demo')->assertSuccessful();

        $this->assertDatabaseCount('portal_assets', 34);
        $this->assertDatabaseCount('courses', 2);
        $this->assertDatabaseCount('branches', 4);
        $this->assertDatabaseEmpty('users');
        Http::assertSentCount(34);
        $this->get(route('portal.section', 'gallery'))->assertOk()->assertSee('demo-gallery-07');
        $profile = PortalEntry::query()->where('slug', 'demo-lima-begum')->firstOrFail();
        $portrait = $profile->assets()->value('storage_key');
        $profile->update(['title_en' => 'Local placeholder']);
        $this->artisan('portal:import-demo', ['--refresh-management' => true])->assertSuccessful();
        $this->assertSame('Lima begum', $profile->refresh()->title_en);
        $this->assertSame($portrait, $profile->assets()->value('storage_key'));
        $branchId = DB::table('branches')->where('code', 'demo-chattogram')->value('id');
        DB::table('branches')->where('id', $branchId)->update(['phone' => null]);
        $this->artisan('portal:import-demo', ['--refresh-branches' => true])->assertSuccessful();
        $this->assertDatabaseHas('branches', ['id' => $branchId, 'phone' => '01700000010']);
        Http::assertSentCount(34);
        $this->get('/')->assertOk()->assertSee(route('branches.index'));
        foreach (['/branches', '/contact'] as $path) {
            $this->get($path)->assertOk()->assertSee('Jamal Khan, Chattogram 4000')->assertSee('tel:01700000010');
        }
        foreach (['/', '/about', '/management'] as $path) {
            $page = $this->get($path)->assertOk()->assertSee('data-management-profile="demo-lima-begum"', false);
            $this->assertSame(10, substr_count($page->getContent(), 'data-management-profile='));
        }
    }

    public function test_demo_media_and_demo_admin_provisioning_are_unavailable_outside_local_mode(): void
    {
        Http::fake();

        $this->artisan('portal:import-demo')->assertFailed();
        $this->artisan('portal:demo-content')->assertFailed();
        $this->artisan('portal:demo-student')->assertFailed();
        $this->artisan('office:create', ['email' => 'office@example.test', '--local-demo' => true])->assertFailed();

        Http::assertNothingSent();
        $this->assertDatabaseEmpty('portal_assets');
        $this->assertDatabaseEmpty('users');
    }

    public function test_local_content_populates_the_portal_without_overwriting_edited_records(): void
    {
        $this->app->instance('env', 'local');
        $this->seed();
        $this->artisan('portal:demo-content')->assertSuccessful();
        $this->assertDatabaseCount('portal_entries', 51);
        $this->assertDatabaseCount('courses', 5);
        $this->assertDatabaseCount('branches', 4);
        $this->assertDatabaseCount('admission_offerings', 20);
        $this->assertDatabaseCount('batches', 28);

        $offering = DB::table('admission_offerings')->first();
        DB::table('admission_offerings')->where('id', $offering->id)->update([
            'stipend_rules' => json_encode(['male' => 450000, 'third_gender' => 850000]),
        ]);
        DB::table('admission_offerings')->where('id', '!=', $offering->id)->orderBy('id')->limit(1)->update([
            'is_active' => false, 'stipend_rules' => json_encode(['female' => 950000]),
        ]);
        $this->get(route('home'))->assertOk()->assertViewHas('overview', [
            'courses' => 5, 'total_seats' => 456, 'branches' => 4, 'max_stipend' => 850000,
        ]);
        DB::table('admission_offerings')->update(['is_active' => true, 'stipend_rules' => null]);

        PortalEntry::query()->where('slug', 'demo-terms-conditions')->update(['title_en' => 'Office edited terms']);
        $this->artisan('portal:demo-content')->assertSuccessful();
        $this->assertDatabaseCount('portal_entries', 51);
        $this->assertDatabaseCount('admission_form_versions', 1);
        $this->get('/apply')->assertRedirectToRoute('account.admission-selection');
        $this->get('/terms/demo-terms-conditions')->assertOk()->assertSee('Office edited terms');
        $this->get('/research/demo-practical-learning')->assertOk();
        $this->get('/downloads/demo-admission-checklist.txt')->assertOk()->assertDownload('suchana-admission-checklist.txt');
        $this->get('/downloads/demo-photo-guide.txt')->assertOk()->assertDownload('suchana-photo-guide.txt');
        $this->get('/citizens-charter/demo-online-admission')->assertOk()->assertSee('See the course page for any applicable fee');
        $this->get('/notices')->assertOk()->assertSee('Skills training admission is open')->assertDontSee('Local preview with sample content');
        $this->getJson('/api/courses')->assertOk()->assertJsonCount(5, 'data')->assertJsonPath('data.0.seats_total', 96);
        $this->getJson('/api/notices')->assertOk()->assertJsonCount(7, 'data');

        $this->app->instance('env', 'testing');
        $branch = DB::table('branches')->where('code', 'demo-sylhet')->value('id');
        $offering = DB::table('admission_offerings')->where('branch_id', $branch)->first();
        $batch = DB::table('batches')->where('admission_offering_id', $offering->id)->value('id');
        $this->post(route('register.store'), [
            'name' => 'Sample Applicant', 'username' => 'sample-applicant', 'email' => 'sample-applicant@example.test',
            'mobile' => '01755550123', 'branch_id' => $branch, 'password' => 'Test applicant passphrase',
            'password_confirmation' => 'Test applicant passphrase',
        ])->assertRedirectToRoute('account.dashboard');
        $this->post(route('account.admission-selection.store'), [
            'offering_id' => $offering->id, 'branch_id' => $branch, 'course_id' => $offering->course_id,
            'session_id' => $offering->admission_session_id, 'batch_id' => $batch,
        ])->assertRedirectToRoute('account.admission-selection');
        $draft = $this->post(route('account.ebt.start'))->assertRedirect();
        $this->get($draft->headers->get('Location'))->assertOk()->assertSee('I have reviewed the application and attachments');
    }

    public function test_local_sample_student_shows_workflow_examples_without_reseeding_them(): void
    {
        $this->app->instance('env', 'local');
        $this->seed();
        $this->artisan('portal:demo-content')->assertSuccessful();
        $this->artisan('portal:demo-student')->assertSuccessful();
        $student = User::query()->where('email', 'demo-student@suchana.test')->sole();
        $originalPassword = $student->password;
        $this->artisan('portal:demo-student')->assertSuccessful();

        $this->assertSame($originalPassword, $student->refresh()->password);
        $this->assertDatabaseCount('applications', 5);
        $this->assertDatabaseCount('attendance_marks', 6);
        $this->assertDatabaseCount('payment_receipts', 0);
        $this->assertDatabaseCount('certificates', 1);
        $this->assertSame(1, DB::table('admission_offerings')->sum('reserved_seats'));

        $this->actingAs($student, 'web')->withSession(['web_auth_version' => $student->auth_version]);
        $this->get(route('account.dashboard'))->assertOk()->assertSee('DEMO-FIRST-AID')->assertSee('DEMO-SMTTI-TRAINING')
            ->assertViewHas('attendanceRate', 83);
        $this->get(route('verify.code', 'DEMO-SMTTI-TRAINING'))->assertOk()
            ->assertSee('data-i18n="certificates.verified"', false)->assertSee('Housekeeping and Guest Service');
        $pending = DB::table('applications')->where('tracking_number', 'DEMO-FIRST-AID')->value('id');
        $detail = $this->get(route('account.ebt.preview', $pending))->assertOk()
            ->assertSee('Payment practice only. Do not send real money.');
        $this->assertSame(50000, $detail->viewData('draft')->fee_minor);
    }
}
