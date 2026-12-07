<?php

namespace Tests\Feature;

use App\Models\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class EbtDocumentsTest extends TestCase
{
    use CreatesEbtIntake, RefreshDatabase;

    public function test_signature_dimensions_are_validated_after_jpeg_orientation(): void
    {
        Storage::fake('admission_documents');
        $this->intake();
        $draft = $this->openDraft();
        $route = route('account.ebt.documents.store', [$draft->id, 'signature']);
        $this->postJson($route, ['file' => UploadedFile::fake()->image('wrong.jpg', 80, 100)])
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $source = UploadedFile::fake()->image('orientation.jpg', 80, 100);
        $jpeg = file_get_contents($source->getPathname());
        $tiff = 'II'.pack('vV', 42, 8).pack('v', 1).pack('vvVv', 0x0112, 3, 1, 6)."\0\0".pack('V', 0);
        $metadata = "Exif\0\0".$tiff;
        $oriented = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($metadata) + 2).$metadata.substr($jpeg, 2);
        $this->postJson($route, ['file' => UploadedFile::fake()->createWithContent('rotated.jpg', $oriented)])->assertCreated();
        $record = DB::table('application_documents')->sole();
        $this->assertSame(100, $record->width_px);
        $this->assertSame(80, $record->height_px);
        $encoded = Storage::disk('admission_documents')->get($record->storage_key);
        $this->assertStringStartsNotWith("\xFF\xD8", $encoded);
        $clean = Crypt::decryptString($encoded);
        $this->assertStringNotContainsString("Exif\0\0", $clean);
        $applicationPage = route('account.ebt.edit', $draft);
        $this->get($applicationPage)->assertOk();
        $this->get(route('account.ebt.documents.show', [$draft->id, $record->id]))->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($applicationPage, session()->previousUrl());
    }

    public function test_incomplete_wrong_type_and_oversized_uploads_preserve_the_current_attachment(): void
    {
        Storage::fake('admission_documents');
        $this->intake();
        $draft = $this->openDraft();
        $this->upload($draft, 'photo', UploadedFile::fake()->image('first.png', 300, 300))->assertCreated();
        $first = DB::table('application_documents')->sole();
        $this->upload($draft, 'photo', UploadedFile::fake()->image('bad-size.png', 299, 300))
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->upload($draft, 'photo', UploadedFile::fake()->image('large.png', 300, 300)->size(2049))
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->upload($draft, 'photo', UploadedFile::fake()->createWithContent('wrong.jpg', 'Plain sample text'))
            ->assertUnprocessable()->assertJsonValidationErrors('file');
        $partial = new UploadedFile(UploadedFile::fake()->image('partial.png')->getPathname(), 'partial.png', 'image/png', UPLOAD_ERR_PARTIAL, true);
        $this->upload($draft, 'photo', $partial)->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->assertDatabaseCount('application_documents', 1);
        $this->assertDatabaseHas('application_documents', ['id' => $first->id, 'superseded_at' => null]);
        $this->upload($draft, 'photo', UploadedFile::fake()->image('second.png', 300, 300))->assertCreated();
        $this->assertDatabaseHas('application_documents', ['id' => $first->id, 'kind' => 'photo', 'version' => 1]);
        $this->assertDatabaseHas('application_documents', ['application_id' => $draft->id, 'kind' => 'photo', 'version' => 2, 'superseded_at' => null]);
        $this->get(route('account.ebt.documents.show', [$draft->id, $first->id]))->assertNotFound();
    }

    public function test_only_policy_enabled_identity_and_overseas_files_are_accepted(): void
    {
        Storage::fake('admission_documents');
        $this->intake(['identity_document' => 'nid_or_birth', 'identity_sides' => 'front_back', 'passport_submission' => 'online',
            'education_document' => true, 'citizenship_submission' => 'online']);
        $draft = $this->openDraft();
        $image = UploadedFile::fake()->image('synthetic.png');

        $this->upload($draft, 'nid', $image)->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->upload($draft, 'nid_front', $image)->assertCreated();
        $this->upload($draft, 'nid_back', $image)->assertCreated();
        $this->upload($draft, 'birth_registration', $image, ['identity_type' => 'birth_registration'])->assertCreated();
        $this->upload($draft, 'passport', $image, ['overseas_work' => '0'])->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->upload($draft, 'passport', $image, ['overseas_work' => '1'])->assertCreated();
        $this->upload($draft, 'education', $image)->assertCreated();
        $this->upload($draft, 'citizenship', $image)->assertCreated();
        $this->assertDatabaseCount('application_documents', 6);
    }

    public function test_attested_pdf_is_download_only_and_its_content_is_private(): void
    {
        Storage::fake('admission_documents');
        $intake = $this->intake();
        $draft = $this->openDraft();
        $malformed = UploadedFile::fake()->createWithContent('incomplete.pdf', "%PDF-1.4\n1 0 obj\n");
        $this->upload($draft, 'nid', $malformed)->assertUnprocessable()->assertJsonValidationErrors('file');
        $prefix = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n";
        $pdf = $prefix."xref\n0 2\n0000000000 65535 f \n0000000009 00000 n \ntrailer\n<< /Size 2 /Root 1 0 R >>\nstartxref\n".strlen($prefix)."\n%%EOF\n";
        $this->upload($draft, 'nid', UploadedFile::fake()->createWithContent('test.pdf', $pdf))->assertCreated();
        $record = DB::table('application_documents')->sole();
        $url = route('account.ebt.documents.show', [$draft->id, $record->id]);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertDownload('ebt-document.pdf');
        $this->get('/storage/'.$record->storage_key)->assertNotFound();
        $this->actingAsGuest('web')->getJson($url)->assertUnauthorized();
        $other = $this->ebtStudent($intake['branch']);
        $this->actingAs($other, 'web')->withSession(['web_auth_version' => $other->auth_version]);
        $this->get($url)->assertNotFound();
        $this->upload($draft, 'nid', UploadedFile::fake()->image('bad-owner.png'))->assertNotFound();
    }

    private function upload(Application $draft, string $kind, UploadedFile $file, array $context = []): TestResponse
    {
        return $this->postJson(route('account.ebt.documents.store', [$draft->id, $kind]), ['file' => $file] + $context);
    }
}
