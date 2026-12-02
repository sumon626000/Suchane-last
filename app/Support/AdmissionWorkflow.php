<?php

namespace App\Support;

use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class AdmissionWorkflow
{
    public const array Statuses = ['pending', 'verified', 'approved', 'cancelled', 'waitlist', 'correction_requested'];

    private const array Active = ['pending', 'submitted', 'under_review', 'verified', 'approved', 'correction_requested'];

    public function __construct(
        private EbtDrafts $drafts,
        private EbtFields $fields,
        private EbtUploads $uploads,
        private AccountAccess $access,
        private CommunicationOutbox $mail,
    ) {}

    public static function status(string $status): string
    {
        return match ($status) {
            'submitted' => 'pending',
            'under_review' => 'verified',
            default => $status,
        };
    }

    public static function transitions(string $status): array
    {
        return match (self::status($status)) {
            'pending' => ['verified', 'approved', 'waitlist', 'correction_requested', 'cancelled'],
            'verified' => ['pending', 'approved', 'waitlist', 'correction_requested', 'cancelled'],
            'approved' => ['verified', 'waitlist', 'cancelled'],
            'waitlist' => ['pending', 'verified', 'approved', 'correction_requested', 'cancelled'],
            'correction_requested' => ['cancelled'],
            'cancelled' => ['pending'],
            default => [],
        };
    }

    public function submit(User $actor, int $application, string $intent, ?int $reviewRevision): Application
    {
        return DB::transaction(function () use ($actor, $application, $intent, $reviewRevision): Application {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($actor->id);
            abort_unless($lockedUser->is_active && $lockedUser->auth_version === $actor->auth_version, 403);
            $draft = $this->drafts->owned($application, $lockedUser, lock: true);
            $this->drafts->requireStudent($lockedUser);
            if ($draft->submitted_at && ($intent === 'initial' || $draft->status !== 'correction_requested')) {
                return $draft;
            }
            $correction = $draft->status === 'correction_requested';
            abort_unless(($intent === 'correction') === $correction, 409);
            if ($correction && $reviewRevision !== $this->latestAction($draft)) {
                throw ValidationException::withMessages(['application' => __('workflow.review_changed')]);
            }

            DB::table('admission_sessions')->where('id', $draft->admission_session_id)->lockForUpdate()->first();
            $policy = EbtPolicy::forApplication($draft);
            $this->drafts->requireEditable($draft, $lockedUser, $policy);
            if (! $draft->consented_at) {
                throw ValidationException::withMessages(['application' => __('workflow.check_first')]);
            }
            $data = $this->fields->validate([], $draft->encrypted_form_data ?? [], $policy, true);
            $this->requireDocuments($draft, $policy, $data);
            $this->requireNoDuplicate($draft, $policy->offering->course_id);

            $draft->forceFill([
                'status' => 'pending',
                'tracking_number' => $draft->tracking_number ?? 'ST-'.strtoupper(bin2hex(random_bytes(16))),
                'submitted_at' => $draft->submitted_at ?? now(),
            ])->save();
            $history = $this->record($draft, $lockedUser, $correction ? 'correction_requested' : 'draft', null);
            $this->access->audit($correction ? 'admission.resubmitted' : 'admission.submitted', $actor, resource: 'applications', resourceId: $draft->id);
            $this->mail->forUser('application_student', 'application-student:'.$history, $lockedUser, [
                'reference' => $draft->tracking_number, 'link' => route('account.ebt.preview', $draft->id),
            ]);
            $this->mail->forOffice('application_office', 'application-office:'.$history, [
                'reference' => $draft->tracking_number, 'link' => route('office.applications.show', $draft->id),
            ]);

            return $draft;
        }, 5);
    }

    /** @param array<string, mixed> $data */
    public function requireDocuments(Application $draft, EbtPolicy $policy, array $data): void
    {
        $documents = $this->drafts->documents($draft);
        $errors = [];
        foreach ($policy->requiredKinds($data) as $kind) {
            $document = $documents->get($kind);
            if (! $document || $this->uploads->read($document->storage_key, $document->sha256) === null) {
                $errors['documents.'.$kind] = __('ebt.missing_document', ['document' => __('ebt.doc_'.$kind)]);
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @return list<int>|null */
    public function branches(User $actor): ?array
    {
        return $this->access->permits($actor, 'applications.review') ? null : $this->access->branchesWithPermission($actor, 'applications.review');
    }

    public function canReview(User $actor): bool
    {
        return $this->branches($actor) !== [];
    }

    public function officeApplication(User $actor, int $id, bool $lock = false): Application
    {
        $scope = $this->branches($actor);
        abort_if($scope === [], 403);
        $query = Application::query()->whereNotNull('submitted_at')
            ->when($scope !== null, fn ($builder) => $builder->whereIn('admission_offering_id', DB::table('admission_offerings')->select('id')->whereIn('branch_id', $scope)));

        return ($lock ? $query->lockForUpdate() : $query)->findOrFail($id);
    }

    public function latestAction(Application $application): int
    {
        return (int) DB::table('application_reviews')->where('application_id', $application->id)->max('id');
    }

    public function history(Application $application): Collection
    {
        return DB::table('application_reviews')->where('application_id', $application->id)
            ->join('users', 'users.id', '=', 'application_reviews.reviewer_id')
            ->latest('application_reviews.id')->get(['application_reviews.*', 'users.name as reviewer_name'])
            ->each(function (stdClass $entry): void {
                $entry->note = $entry->encrypted_note === null ? null : Crypt::decryptString($entry->encrypted_note);
                unset($entry->encrypted_note);
            });
    }

    public function review(User $actor, int $id, string $target, ?string $note, int $revision): Application
    {
        $current = $this->officeApplication($actor, $id);

        return DB::transaction(function () use ($actor, $current, $target, $note, $revision): Application {
            $student = User::query()->lockForUpdate()->findOrFail($current->applicant_id);
            $application = $this->officeApplication($actor, $current->id, lock: true);
            $prior = self::status($application->status);
            if ($prior === $target) {
                return $application;
            }
            if ($revision !== $this->latestAction($application) || ! in_array($target, self::transitions($prior), true)) {
                throw ValidationException::withMessages(['status' => __('workflow.review_changed')]);
            }
            DB::table('admission_sessions')->where('id', $application->admission_session_id)->lockForUpdate()->first();
            $offering = DB::table('admission_offerings')->where('id', $application->admission_offering_id)->lockForUpdate()->first();
            if (in_array($target, self::Active, true)) {
                $this->requireNoDuplicate($application, $offering->course_id);
            }

            if ($target === 'approved') {
                $this->reserve($application, $offering);
            } elseif ($prior === 'approved') {
                $released = DB::table('admission_offerings')->where('id', $offering->id)->where('reserved_seats', '>', 0)->decrement('reserved_seats');
                if ($released !== 1) {
                    throw ValidationException::withMessages(['status' => __('workflow.seat_mismatch')]);
                }
            }

            $application->forceFill(['status' => $target]);
            if ($target === 'correction_requested') {
                $application->consented_at = null;
            }
            $application->save();
            $history = $this->record($application, $actor, $prior, $note);
            $this->access->audit('admission.reviewed', $actor, resource: 'applications', resourceId: $application->id);
            $this->mail->forUser('application_status', 'application-status:'.$history, $student, [
                'reference' => $application->tracking_number ?? '', 'link' => route('account.ebt.preview', $application->id),
                'status' => __('workflow.'.$target, [], $student->preferredLocale()),
            ]);

            return $application;
        }, 5);
    }

    private function requireNoDuplicate(Application $application, int $course): void
    {
        $duplicate = DB::table('applications')->join('admission_offerings', 'admission_offerings.id', '=', 'applications.admission_offering_id')
            ->where('applications.applicant_id', $application->applicant_id)->where('applications.id', '!=', $application->id)
            ->where('admission_offerings.course_id', $course)->whereIn('applications.status', self::Active)->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['application' => __('workflow.duplicate')]);
        }
    }

    private function reserve(Application $application, stdClass $offering): void
    {
        $batch = $application->batch_id === null ? null : DB::table('batches')->where('id', $application->batch_id)->lockForUpdate()->first();
        if ($batch && (! $batch->is_active || DB::table('applications')->where('batch_id', $batch->id)->where('status', 'approved')->count() >= $batch->capacity)) {
            throw ValidationException::withMessages(['status' => __('workflow.no_seats')]);
        }
        $reserved = DB::table('admission_offerings')->where('id', $offering->id)->where('is_active', true)
            ->whereColumn('reserved_seats', '<', 'capacity')->increment('reserved_seats');
        if ($reserved !== 1) {
            throw ValidationException::withMessages(['status' => __('workflow.no_seats')]);
        }
    }

    private function record(Application $application, User $actor, string $prior, ?string $note): int
    {
        return DB::table('application_reviews')->insertGetId([
            'application_id' => $application->id, 'reviewer_id' => $actor->id, 'prior_status' => $prior,
            'resulting_status' => $application->status, 'encrypted_note' => $note === null ? null : Crypt::encryptString($note),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
