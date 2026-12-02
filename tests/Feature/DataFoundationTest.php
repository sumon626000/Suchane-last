<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DataFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seeder_can_repeat_without_creating_any_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(['admin', 'branch-manager', 'portal-editor', 'student', 'trainer'], DB::table('roles')->orderBy('code')->pluck('code')->all());
        $this->assertDatabaseEmpty('users');
        $this->assertDatabaseEmpty('role_user');
    }

    public function test_application_payload_is_encrypted_and_excluded_from_serialization(): void
    {
        $catalogue = $this->catalogue('A');
        $details = ['identity_number' => 'synthetic-id-12345'];

        $application = $this->application($catalogue, [
            'encrypted_form_data' => $details,
            'admission_snapshot' => ['document_rules' => ['photo' => ['width_px' => 300, 'height_px' => 300]]],
            'fee_minor' => 12000,
        ]);

        $raw = DB::table('applications')->where('id', $application->id)->value('encrypted_form_data');
        $this->assertIsString($raw);
        $this->assertStringNotContainsString('synthetic-id-12345', $raw);
        $this->assertSame($details, $application->fresh()->encrypted_form_data);
        $this->assertArrayNotHasKey('encrypted_form_data', $application->toArray());
        $this->assertArrayNotHasKey('submission_key', $application->toArray());
        $this->assertSame(12000, $application->fresh()->fee_minor);
    }

    public function test_application_rejects_an_unrelated_form_version(): void
    {
        $catalogue = $this->catalogue('A');
        $other = $this->catalogue('B');

        $this->expectException(QueryException::class);

        $this->application($catalogue, ['admission_form_version_id' => $other['version']]);
    }

    public function test_application_rejects_a_batch_from_an_unrelated_offering(): void
    {
        $catalogue = $this->catalogue('A');
        $other = $this->catalogue('B');

        $this->expectException(QueryException::class);

        $this->application($catalogue, ['batch_id' => $other['batch']]);
    }

    public function test_application_does_not_save_the_same_submission_key_twice_for_an_applicant(): void
    {
        $catalogue = $this->catalogue('A');
        $application = $this->application($catalogue);

        $this->expectException(QueryException::class);

        $this->application($catalogue, [
            'applicant_id' => $application->applicant_id,
            'submission_key' => $application->submission_key,
        ]);
    }

    public function test_payment_merchant_transaction_cannot_be_reused_for_a_second_attempt(): void
    {
        $app = $this->application($this->catalogue('A'));
        $this->payment($app, 'FIRST', 'TX-SYNTHETIC');

        $this->expectException(QueryException::class);

        $this->payment($app, 'SECOND', 'TX-SYNTHETIC');
    }

    public function test_receipt_cannot_link_an_attempt_from_another_application(): void
    {
        $catalogue = $this->catalogue('A');
        $app = $this->application($catalogue);
        $other = $this->application($catalogue);
        $paymentId = $this->payment($app, 'FIRST', 'TX-FIRST');

        $this->expectException(QueryException::class);

        $this->issueReceipt($other->id, $paymentId, 'RECEIPT-01');
    }

    public function test_application_can_have_only_one_receipt_even_with_distinct_payment_attempts(): void
    {
        $app = $this->application($this->catalogue('A'));
        $first = $this->payment($app, 'FIRST', 'TX-FIRST');
        $second = $this->payment($app, 'SECOND', 'TX-SECOND');

        $this->issueReceipt($app->id, $first, 'RECEIPT-01');
        $this->assertDatabaseHas('payment_receipts', ['application_id' => $app->id, 'payment_attempt_id' => $first]);

        $this->expectException(QueryException::class);

        $this->issueReceipt($app->id, $second, 'RECEIPT-02');
    }

    public function test_attendance_has_one_mark_per_student_per_session(): void
    {
        $catalogue = $this->catalogue('A');
        $trainer = User::factory()->create();
        $student = User::factory()->create();
        $attendanceSession = DB::table('attendance_sessions')->insertGetId([
            'batch_id' => $catalogue['batch'],
            'created_by' => $trainer->id,
            'session_date' => '2026-12-01',
        ]);

        $mark = [
            'attendance_session_id' => $attendanceSession,
            'student_id' => $student->id,
            'recorded_by' => $trainer->id,
            'status' => 'present',
            'source' => 'manual',
            'recorded_at' => now(),
        ];
        DB::table('attendance_marks')->insert($mark);

        $this->expectException(QueryException::class);

        DB::table('attendance_marks')->insert($mark);
    }

    public function test_admission_documents_are_isolated_from_public_and_servable_disks(): void
    {
        $path = Storage::disk('admission_documents')->path('example.pdf');

        $this->assertStringContainsString(storage_path('app/admission-documents'), $path);
        $this->assertFalse(config('filesystems.disks.admission_documents.serve'));
        $this->assertSame('private', config('filesystems.disks.admission_documents.visibility'));
        $this->assertFalse(str_starts_with($path, config('filesystems.disks.local.root')));
        $this->assertFalse(str_starts_with($path, config('filesystems.disks.public.root')));
    }

    public function test_a_manual_certificate_can_record_its_holder_and_course_without_an_application(): void
    {
        $catalogue = $this->catalogue('A');
        $holder = User::factory()->create();
        $issuer = User::factory()->create();

        DB::table('certificates')->insert([
            'application_id' => null,
            'holder_id' => $holder->id,
            'course_id' => $catalogue['course'],
            'issued_by' => $issuer->id,
            'issuance_key' => (string) Str::uuid(),
            'certificate_number' => 'SYNTHETIC-CERTIFICATE',
            'verification_code' => 'synthetic-verification-code',
            'certificate_snapshot' => '{}',
            'issued_at' => now(),
        ]);

        $this->assertDatabaseHas('certificates', [
            'application_id' => null,
            'holder_id' => $holder->id,
            'course_id' => $catalogue['course'],
        ]);
    }

    /** @return array{course: int, session: int, version: int, offering: int, batch: int} */
    private function catalogue(string $suffix): array
    {
        $branch = DB::table('branches')->insertGetId([
            'code' => 'BR-'.$suffix,
            'name_bn' => 'পরীক্ষার শাখা',
            'name_en' => 'Test branch',
        ]);
        $course = DB::table('courses')->insertGetId([
            'code' => 'CR-'.$suffix,
            'title_bn' => 'পরীক্ষার কোর্স',
            'title_en' => 'Test course',
        ]);
        $session = DB::table('admission_sessions')->insertGetId([
            'code' => 'SESSION-'.$suffix,
            'title_bn' => 'পরীক্ষার সেশন',
            'title_en' => 'Test session',
            'opens_at' => '2026-12-01 00:00:00',
            'closes_at' => '2026-12-31 23:59:59',
        ]);
        $version = DB::table('admission_form_versions')->insertGetId([
            'admission_session_id' => $session,
            'version' => 1,
            'declaration_bn' => 'পরীক্ষার লেখা',
            'declaration_en' => 'Synthetic test declaration',
            'document_rules' => '{}',
        ]);
        $offering = DB::table('admission_offerings')->insertGetId([
            'admission_session_id' => $session,
            'branch_id' => $branch,
            'course_id' => $course,
            'capacity' => 2,
        ]);
        $batch = DB::table('batches')->insertGetId([
            'admission_offering_id' => $offering,
            'code' => 'BATCH-'.$suffix,
            'title_bn' => 'পরীক্ষার ব্যাচ',
            'title_en' => 'Test batch',
            'capacity' => 2,
        ]);

        return compact('course', 'session', 'version', 'offering', 'batch');
    }

    /**
     * @param  array{course: int, session: int, version: int, offering: int, batch: int}  $catalogue
     * @param  array<string, mixed>  $attributes
     */
    private function application(array $catalogue, array $attributes = []): Application
    {
        return Application::factory()
            ->forOffering($catalogue['offering'], $catalogue['session'], $catalogue['version'])
            ->create($attributes + ['batch_id' => $catalogue['batch']]);
    }

    private function payment(Application $application, string $order, string $transaction): int
    {
        return DB::table('payment_attempts')->insertGetId([
            'application_id' => $application->id,
            'checkout_key' => (string) Str::uuid(),
            'provider' => 'bkash',
            'environment' => 'sandbox',
            'merchant_reference' => $order,
            'transaction_reference' => $transaction,
            'amount_minor' => 12000,
        ]);
    }

    private function issueReceipt(int $applicationId, int $attemptId, string $number): void
    {
        DB::table('payment_receipts')->insert([
            'application_id' => $applicationId,
            'payment_attempt_id' => $attemptId,
            'receipt_number' => $number,
            'amount_minor' => 12000,
            'issued_at' => now(),
        ]);
    }
}
