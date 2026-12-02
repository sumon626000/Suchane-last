<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\OperationsBackup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OperationsRecoveryTest extends TestCase
{
    use CreatesEbtIntake;

    public function test_encrypted_snapshot_restores_application_document_receipt_and_certificate_in_an_isolated_database(): void
    {
        $sandbox = storage_path('framework/testing/restore-'.Str::ulid());
        File::ensureDirectoryExists($sandbox, 0700);
        $database = $sandbox.'/source.sqlite';
        touch($database);
        $previousDatabase = config('database.connections.sqlite.database');
        config(['database.connections.sqlite.database' => $database, 'operations.root' => $sandbox.'/operations', 'cache.default' => 'array']);
        DB::purge('sqlite');
        foreach (['admission_documents', 'portal_media', 'local', 'public'] as $name) {
            config(['filesystems.disks.'.$name.'.root' => $sandbox.'/source-media/'.$name]);
            Storage::forgetDisk($name);
        }

        try {
            $this->artisan('migrate', ['--force' => true])->assertSuccessful();
            Storage::disk('public')->put('.gitignore', "*\n!.gitignore\n");
            $fixture = $this->intake();
            $student = $fixture['student'];
            $draft = $this->openDraft();
            $download = $this->postJson(route('account.ebt.documents.store', [$draft->id, 'photo']), ['file' => UploadedFile::fake()->image('sample.png', 300, 300)])
                ->assertCreated()->json('url');
            $draft->forceFill(['status' => 'pending', 'tracking_number' => 'ST-RESTORE-001', 'submitted_at' => now()])->save();
            $payment = DB::table('payment_attempts')->insertGetId([
                'application_id' => $draft->id, 'checkout_key' => (string) Str::uuid(), 'provider' => 'bkash', 'environment' => 'sandbox',
                'merchant_reference' => 'ORDER-RESTORE', 'amount_minor' => 89550, 'status' => 'paid', 'transaction_reference' => 'TRX-RESTORED',
            ]);
            DB::table('payment_receipts')->insert(['application_id' => $draft->id, 'payment_attempt_id' => $payment,
                'receipt_number' => 'RC-RESTORE-001', 'amount_minor' => 89550, 'issued_at' => now()]);
            $secret = str_repeat('b', 64);
            DB::table('account_api_tokens')->insert(['user_id' => $student->id, 'scope' => 'web', 'token_digest' => hash('sha256', $secret),
                'auth_version' => $student->auth_version, 'expires_at' => now()->addHour(), 'created_at' => now()]);
            DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0,
                'available_at' => now()->timestamp, 'created_at' => now()->timestamp]);
            $admin = $this->administrator();
            $this->actingAs($admin, 'office')->withSession(['office_auth_version' => $admin->auth_version, 'preferred_language' => 'en']);
            $pdf = $this->samplePdf();
            $this->post(route('office.certificates.store'), [
                'holder_id' => $student->id, 'course_id' => $fixture['course'], 'confirm_completion' => 1,
                'pdf_file' => UploadedFile::fake()->createWithContent('certificate.pdf', $pdf),
            ])->assertRedirect();
            $certificate = DB::table('certificates')->value('certificate_number');
            $this->post(route('office.operations.create'))->assertRedirect(route('office.operations.index'));
            $service = app(OperationsBackup::class);
            $code = $service->work();
            $row = DB::table('operation_backups')->find($code);
            $this->assertSame('ready', $row->status, $row->failure_code ?? '');
            $this->assertSame(2, $row->file_count);
            $artifact = $service->artifact($code);
            $this->assertFileExists($artifact);
            $this->assertStringStartsWith('SMTBACKUP', file_get_contents($artifact));
            $this->assertStringNotContainsString('TRX-RESTORED', file_get_contents($artifact));
            $this->get(route('office.operations.download', $code))->assertDownload($code.'.smtbackup');
            Auth::guard('office')->logout();
            $this->get(route('office.operations.download', $code))->assertRedirect(route('office.login'));

            $invalid = $sandbox.'/invalid.smtbackup';
            $truncated = file_get_contents($artifact);
            file_put_contents($invalid, substr($truncated, 0, -25));
            $this->artisan('operations:restore', ['archive' => $invalid, 'name' => 'invalid'])->assertFailed();
            $this->assertDirectoryDoesNotExist($sandbox.'/operations/restores/invalid');
            $this->artisan('operations:restore', ['archive' => $artifact, 'name' => 'recovery-drill'])->assertSuccessful();
            $restored = $sandbox.'/operations/restores/recovery-drill';
            $this->artisan('operations:restore', ['archive' => $artifact, 'name' => 'recovery-drill'])->assertFailed();
            $this->assertFileExists($restored.'/db/database.sqlite');
            $this->assertFileExists($database);

            config(['database.connections.sqlite.database' => $restored.'/db/database.sqlite']);
            DB::purge('sqlite');
            foreach (['admission_documents', 'portal_media', 'local', 'public'] as $name) {
                config(['filesystems.disks.'.$name.'.root' => $restored.'/media/'.$name]);
                Storage::forgetDisk($name);
            }
            $this->getJson('/api/me', ['Authorization' => 'Bearer '.$secret])->assertUnauthorized();
            $this->actingAs($student, 'web')->withSession(['web_auth_version' => $student->auth_version, 'preferred_language' => 'en']);
            $this->get(route('account.ebt.preview', $draft->id))->assertOk()->assertSeeText('ST-RESTORE-001');
            $this->get($download)->assertOk()->assertHeader('Content-Type', 'image/png');
            $this->get(route('account.ebt.payments.receipt', $draft->id))->assertOk()->assertSeeText('RC-RESTORE-001');
            $this->assertSame($pdf, $this->get(route('certificate.pdf', $certificate))->assertOk()->getContent());
            $this->assertDatabaseHas('notification_deliveries', ['event_code' => 'certificate', 'status' => 'uncertain', 'failure_code' => 'restored_snapshot']);
            $this->assertDatabaseCount('jobs', 0);

            config(['database.connections.sqlite.database' => $database, 'operations.retention_days' => 30]);
            DB::purge('sqlite');
            $this->assertDatabaseCount('jobs', 1);
            DB::table('operation_backups')->where('id', $code)->update(['finished_at' => now()->subDays(31)]);
            $this->artisan('operations:expire-backups')->assertSuccessful();
            $this->assertDatabaseHas('operation_backups', ['id' => $code, 'status' => 'expired']);
            $this->assertFileDoesNotExist($artifact);
        } finally {
            DB::purge('sqlite');
            config(['database.connections.sqlite.database' => $previousDatabase]);
            File::deleteDirectory($sandbox);
        }
    }

    private function administrator(): User
    {
        $user = User::factory()->create()->forceFill(['office_mfa_secret' => 'TEST', 'office_mfa_last_step' => 2]);
        $user->save();
        DB::table('role_user')->insert(['user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'admin')->value('id')]);

        return $user->refresh();
    }

    private function samplePdf(): string
    {
        $body = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n";
        $offset = strlen($body);

        return $body."xref\n0 2\n0000000000 65535 f \n0000000009 00000 n \ntrailer\n<< /Size 2 /Root 1 0 R >>\nstartxref\n".$offset."\n%%EOF\n";
    }
}
