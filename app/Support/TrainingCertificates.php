<?php

namespace App\Support;

use App\Models\Application;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use stdClass;

class TrainingCertificates
{
    public function __construct(private AccountAccess $access, private CommunicationOutbox $mail) {}

    public function issued(): Builder
    {
        return DB::table('certificates')->where('status', 'issued')->whereNull('revoked_at');
    }

    public function issuedFor(User $user): Builder
    {
        return $this->issued()->where(fn ($query) => $query->where('holder_id', $user->id)
            ->orWhere(fn ($legacy) => $legacy->whereNull('holder_id')->whereIn('application_id',
                DB::table('applications')->where('applicant_id', $user->id)->select('id'))));
    }

    public function lookup(string $value): ?stdClass
    {
        $value = trim(LocalizedValues::normalizeDigits($value));

        return DB::table('certificates')->where(function ($query) use ($value): void {
            $query->whereIn('certificate_number', [$value, strtoupper($value)])
                ->orWhereIn('verification_code', [$value, strtoupper($value)]);
        })->first();
    }

    public function authorize(Request $request, string $number): stdClass
    {
        $web = Auth::guard('web')->user();
        $office = $this->access->officeSession($request);
        if ($office && $this->access->permits($office, 'certificates.manage')) {
            return $this->issued()->where('certificate_number', $number)->first() ?? abort(404);
        }
        if ($web instanceof User && $this->access->sessionMatches($request, $web, 'web')
            && $this->access->hasGlobalRole($web, 'student')) {
            return $this->issuedFor($web)->where('certificate_number', $number)->first() ?? abort(404);
        }

        abort(404);
    }

    public function info(stdClass $certificate): array
    {
        return json_decode($certificate->certificate_snapshot, true, flags: JSON_THROW_ON_ERROR);
    }

    public function link(stdClass $certificate): string
    {
        return rtrim(config('app.url'), '/').route('verify.code', $certificate->verification_code, absolute: false);
    }

    public function issue(User $actor, int $holder, int $course, ?int $application = null): stdClass
    {
        abort_unless($this->access->permits($actor, 'certificates.manage'), 403);

        return DB::transaction(function () use ($actor, $holder, $course, $application): stdClass {
            $student = User::query()->lockForUpdate()->find($holder);
            $trainingCourse = DB::table('courses')->find($course);
            if (! $student?->is_active || ! $this->access->hasGlobalRole($student, 'student') || ! $trainingCourse) {
                throw ValidationException::withMessages(['holder_id' => __('certificates.ineligible')]);
            }
            $approved = $application === null ? null : Application::query()->lockForUpdate()
                ->where('applicant_id', $holder)->where('status', 'approved')
                ->whereIn('admission_offering_id', DB::table('admission_offerings')->select('id')->where('course_id', $course))
                ->find($application);
            if ($application !== null && ! $approved) {
                throw ValidationException::withMessages(['applications' => __('certificates.ineligible')]);
            }
            $records = DB::table('certificates');
            $legacy = DB::table('applications')->join('admission_offerings', 'admission_offerings.id', '=', 'applications.admission_offering_id')
                ->where('applications.applicant_id', $holder)->where('admission_offerings.course_id', $course)->select('applications.id');
            $duplicate = (clone $records)->where(fn ($query) => $query->where(['holder_id' => $holder, 'course_id' => $course])
                ->orWhereIn('application_id', $legacy))->first();
            if ($duplicate) {
                return $duplicate;
            }
            $form = $approved?->encrypted_form_data ?? [];
            $snapshot = [
                'holder_bn' => $form['applicant_bn'] ?? $student->name, 'holder_en' => $form['applicant_en'] ?? $student->name,
                'course_bn' => $approved?->admission_snapshot['course_bn'] ?? $trainingCourse->title_bn,
                'course_en' => $approved?->admission_snapshot['course_en'] ?? $trainingCourse->title_en,
            ];
            $id = $records->insertGetId([
                'holder_id' => $holder, 'course_id' => $course, 'application_id' => $approved?->id,
                'issued_by' => $actor->id, 'issuance_key' => (string) Str::uuid(),
                'certificate_number' => 'SMT-'.now('Asia/Dhaka')->year.'-'.strtoupper(bin2hex(random_bytes(8))),
                'verification_code' => strtoupper(bin2hex(random_bytes(16))),
                'status' => 'issued', 'certificate_snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
                'issued_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $issued = $records->find($id);
            $this->access->audit('certificate.issued', $actor, resource: 'certificates', resourceId: $id);
            $this->mail->forUser('certificate', 'certificate:'.$id, $student, [
                'reference' => $issued->certificate_number, 'link' => route('certificate.show', $issued->certificate_number),
            ]);

            return $issued;
        }, 5);
    }
}
