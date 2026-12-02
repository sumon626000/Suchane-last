<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\User;
use App\Support\EbtPolicy;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use stdClass;

#[Signature('portal:demo-student')]
#[Description('Populate a fictional student dashboard in the local portal')]
class PopulatePortalDemoStudent extends Command
{
    private const string Email = 'demo-student@suchana.test';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('The demo student is available only in the local environment.');

            return self::FAILURE;
        }

        $role = DB::table('roles')->where('code', 'student')->value('id');
        $branch = DB::table('branches')->where('code', 'demo-sylhet')->where('is_active', true)->value('id');
        $session = DB::table('admission_sessions')->where('code', 'demo-intake')->value('id');
        $version = DB::table('admission_form_versions')->where('admission_session_id', $session)->where('version', 1)->value('id');
        if (! $role || ! $branch || ! $session || ! $version) {
            $this->error('Seed the roles and load the demo catalogue with portal:demo-content first.');

            return self::FAILURE;
        }

        $password = DB::transaction(function () use ($role, $branch, $session, $version): ?string {
            $student = User::query()->where('email', self::Email)->first();
            $password = null;
            if (! $student) {
                $password = Str::password(20, symbols: false, spaces: false);
                $student = User::create([
                    'name' => 'Suchana Training Student', 'email' => self::Email, 'username' => 'suchana-demo-student', 'password' => $password,
                ]);
                $student->forceFill(['primary_branch_id' => $branch])->save();
                DB::table('role_user')->insert(['user_id' => $student->id, 'role_id' => $role]);
            }
            if ($student->primary_branch_id !== $branch || ! DB::table('role_user')->where(['user_id' => $student->id, 'role_id' => $role])->exists()) {
                throw new RuntimeException('The reserved demo account no longer belongs to the demo student branch.');
            }

            $office = User::firstOrCreate(['email' => 'demo-records-office@suchana.test'], [
                'name' => 'Training Records Office', 'password' => Str::password(32),
            ]);
            if ($office->wasRecentlyCreated) {
                $office->forceFill(['is_active' => false])->save();
            }

            $statuses = [
                'driving' => 'draft', 'training' => 'verified', 'english' => 'correction_requested',
                'housekeeping' => 'approved', 'first-aid' => 'pending',
            ];
            foreach ($statuses as $course => $status) {
                $offering = DB::table('admission_offerings')
                    ->join('courses', 'courses.id', '=', 'admission_offerings.course_id')
                    ->where('courses.code', 'demo-'.$course)
                    ->where(['admission_offerings.branch_id' => $branch, 'admission_offerings.admission_session_id' => $session])
                    ->first(['admission_offerings.*']) ?? throw new RuntimeException('Missing demo offering: '.$course);
                $batch = DB::table('batches')->where('admission_offering_id', $offering->id)->where('code', 'demo-morning')
                    ->first() ?? throw new RuntimeException('Missing demo batch: '.$course);
                $this->sampleApplication($student, $office, $offering, $batch, $version, $course, $status);
            }

            return $password;
        }, 3);

        $this->info('Local demo student: '.self::Email);
        if ($password !== null) {
            $this->line('Local demo password: '.$password);
        }

        return self::SUCCESS;
    }

    private function sampleApplication(User $student, User $office, stdClass $offering, stdClass $batch, int $version, string $course, string $status): void
    {
        $reference = 'DEMO-'.strtoupper($course);
        $exists = Application::query()->where('applicant_id', $student->id)
            ->where('admission_offering_id', $offering->id)
            ->exists();
        if ($exists) {
            return;
        }
        if ($status === 'approved') {
            $reserved = DB::table('admission_offerings')->where('id', $offering->id)
                ->whereColumn('reserved_seats', '<', 'capacity')->increment('reserved_seats');
            if ($reserved !== 1) {
                throw new RuntimeException('The demo approval has no seat available.');
            }
        }

        $submitted = $status !== 'draft';
        $application = (new Application)->forceFill([
            'applicant_id' => $student->id, 'admission_offering_id' => $offering->id,
            'admission_session_id' => $offering->admission_session_id, 'admission_form_version_id' => $version,
            'batch_id' => $batch->id, 'submission_key' => (string) Str::uuid(), 'status' => $status,
            'fee_minor' => $offering->fee_minor, 'tracking_number' => $submitted ? $reference : null,
            'submitted_at' => $submitted ? now()->subDay() : null,
            'consented_at' => $submitted && $status !== 'correction_requested' ? now()->subDay() : null,
            'encrypted_form_data' => [
                'applicant_bn' => 'সূচনার প্রশিক্ষণার্থী', 'applicant_en' => 'Suchana Training Student',
                'email' => $student->email, 'identity_type' => 'nid',
            ],
        ]);
        $policy = EbtPolicy::forApplication($application);
        $application->forceFill(['admission_snapshot' => [
            'branch_bn' => $policy->offering->branch_bn, 'branch_en' => $policy->offering->branch_en,
            'course_bn' => $policy->offering->course_bn, 'course_en' => $policy->offering->course_en,
            'session_bn' => $policy->offering->session_bn, 'session_en' => $policy->offering->session_en,
            'batch_bn' => $batch->title_bn, 'batch_en' => $batch->title_en,
            'payment_timing' => $offering->payment_timing, 'stipends' => $policy->stipends,
            'age_reference_date' => $policy->ageReference,
        ]])->save();

        if ($submitted) {
            $this->insert('application_reviews', [
                'application_id' => $application->id, 'reviewer_id' => $student->id,
                'prior_status' => 'draft', 'resulting_status' => 'pending',
            ], timestamp: now()->subDay());
        }
        if (in_array($status, ['verified', 'approved', 'correction_requested'], true)) {
            $this->insert('application_reviews', [
                'application_id' => $application->id, 'reviewer_id' => $office->id,
                'prior_status' => 'pending', 'resulting_status' => $status,
                'encrypted_note' => $status === 'correction_requested' ? Crypt::encryptString('Please update your address before resubmitting.') : null,
            ]);
        }
        if ($status === 'approved') {
            $this->sampleAttendanceAndCertificate($application, $student, $office, $offering);
        }
    }

    private function sampleAttendanceAndCertificate(Application $application, User $student, User $office, stdClass $offering): void
    {
        foreach (['present', 'absent', 'late', 'present', 'present', 'present'] as $offset => $status) {
            $date = today('Asia/Dhaka')->subDays($offset + 1)->toDateString();
            $identity = ['batch_id' => $application->batch_id, 'session_date' => $date, 'slot' => 1];
            $this->insert('attendance_sessions', $identity + ['created_by' => $office->id]);
            $this->insert('attendance_marks', [
                'attendance_session_id' => DB::table('attendance_sessions')->where($identity)->value('id'),
                'student_id' => $student->id, 'recorded_by' => $office->id, 'status' => $status,
                'source' => 'manual', 'recorded_at' => now(),
            ]);
        }

        $this->insert('certificates', [
            'application_id' => $application->id, 'holder_id' => $student->id, 'course_id' => $offering->course_id,
            'issued_by' => $office->id, 'issuance_key' => (string) Str::uuid(),
            'certificate_number' => 'DEMO-SMTTI-TRAINING', 'verification_code' => 'DEMO-SMTTI-TRAINING',
            'status' => 'issued', 'issued_at' => now(),
            'certificate_snapshot' => json_encode([
                'holder_bn' => 'সূচনার প্রশিক্ষণার্থী', 'holder_en' => 'Suchana Training Student',
                'course_bn' => $application->admission_snapshot['course_bn'],
                'course_en' => $application->admission_snapshot['course_en'],
            ], JSON_THROW_ON_ERROR),
        ]);
    }

    /** @param array<string, mixed> $data */
    private function insert(string $table, array $data, ?Carbon $timestamp = null): void
    {
        $timestamp ??= now();
        DB::table($table)->insertOrIgnore($data + ['created_at' => $timestamp, 'updated_at' => $timestamp]);
    }
}
