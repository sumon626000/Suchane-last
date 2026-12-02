<?php

namespace App\Support;

use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EbtDrafts
{
    public function __construct(private AdmissionCatalogue $catalogue, private AccountAccess $access) {}

    public function requireStudent(User $student): void
    {
        abort_unless($this->access->hasGlobalRole($student, 'student'), 403);
    }

    public function authorizeOwner(Application $application, User $user): void
    {
        abort_unless((int) $application->applicant_id === $user->id, 404);
    }

    public function owned(int $id, User $user, bool $lock = false): Application
    {
        $query = Application::query()->where('applicant_id', $user->id);

        return ($lock ? $query->lockForUpdate() : $query)->findOrFail($id);
    }

    /** @param array<string,mixed> $selection */
    public function start(User $student, array $selection): Application
    {
        $this->requireStudent($student);
        if (($selection['owner_id'] ?? null) !== $student->id) {
            throw ValidationException::withMessages(['offering_id' => __('ebt.select_first')]);
        }

        return DB::transaction(function () use ($student, $selection): Application {
            $account = User::query()->whereKey($student->id)->lockForUpdate()->firstOrFail();
            abort_unless($account->is_active && $account->auth_version === $student->auth_version, 403);
            $choice = $this->catalogue->validateSelection($account, $selection);
            if ($choice['form_version_id'] !== ($selection['form_version_id'] ?? null)) {
                throw ValidationException::withMessages(['offering_id' => __('catalogue.selection_expired')]);
            }

            $draft = Application::query()->where('applicant_id', $account->id)->where('status', 'draft')
                ->where('admission_offering_id', $choice['offering_id'])->where('admission_form_version_id', $choice['form_version_id'])
                ->where('batch_id', $choice['batch_id'])->latest('id')->first();
            if ($draft) {
                return $draft;
            }

            $draft = (new Application)->forceFill([
                'applicant_id' => $account->id, 'status' => 'draft', 'submission_key' => (string) Str::uuid(),
                'admission_session_id' => $choice['session_id'], 'admission_offering_id' => $choice['offering_id'],
                'admission_form_version_id' => $choice['form_version_id'], 'batch_id' => $choice['batch_id'],
                'encrypted_form_data' => ['email' => $account->email, 'mobile' => $account->mobile, 'identity_type' => 'nid'],
            ]);
            $policy = EbtPolicy::forApplication($draft);
            $batch = $choice['batch_id'] === null ? null : DB::table('batches')->find($choice['batch_id']);
            $draft->forceFill([
                'fee_minor' => $policy->offering->fee_minor,
                'admission_snapshot' => [
                    'branch_bn' => $policy->offering->branch_bn, 'branch_en' => $policy->offering->branch_en,
                    'course_bn' => $policy->offering->course_bn, 'course_en' => $policy->offering->course_en,
                    'session_bn' => $policy->offering->session_bn, 'session_en' => $policy->offering->session_en,
                    'batch_bn' => $batch?->title_bn, 'batch_en' => $batch?->title_en, 'stipends' => $policy->stipends,
                    'age_reference_date' => $policy->ageReference,
                    'payment_timing' => $policy->offering->payment_timing,
                    'payment_instructions_bn' => $policy->offering->payment_instructions_bn,
                    'payment_instructions_en' => $policy->offering->payment_instructions_en,
                ],
            ])->save();
            $this->access->audit('ebt.draft_created', $student, resource: 'applications', resourceId: $draft->id);

            return $draft;
        }, 3);
    }

    public function requireEditable(Application $application, User $user, EbtPolicy $policy): void
    {
        $this->authorizeOwner($application, $user);
        $this->requireStudent($user);
        if ($application->status === 'correction_requested' && $application->submitted_at
            && $user->primary_branch_id === (int) $policy->offering->branch_id) {
            return;
        }
        if ($application->status !== 'draft') {
            throw ValidationException::withMessages(['application' => __('ebt.draft_readonly')]);
        }
        try {
            $selection = $this->catalogue->validateSelection($user, [
                'offering_id' => (int) $application->admission_offering_id, 'branch_id' => (int) $policy->offering->branch_id,
                'course_id' => (int) $policy->offering->course_id, 'session_id' => (int) $application->admission_session_id,
                'batch_id' => $application->batch_id === null ? null : (int) $application->batch_id,
            ]);
        } catch (ValidationException) {
            throw ValidationException::withMessages(['application' => __('ebt.draft_readonly')]);
        }
        if ($selection['form_version_id'] !== (int) $application->admission_form_version_id) {
            throw ValidationException::withMessages(['application' => __('ebt.policy_changed')]);
        }
    }

    public function canEdit(Application $application, User $user, EbtPolicy $policy): bool
    {
        try {
            $this->requireEditable($application, $user, $policy);

            return true;
        } catch (ValidationException) {
            return false;
        }
    }

    public function documents(Application $application): Collection
    {
        return DB::table('application_documents')->where('application_id', $application->id)->whereNull('superseded_at')->get()->keyBy('kind');
    }

    public function revision(Application $application): string
    {
        return hash('sha256', (string) $application->getRawOriginal('encrypted_form_data'));
    }
}
