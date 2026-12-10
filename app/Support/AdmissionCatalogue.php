<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class AdmissionCatalogue
{
    public function __construct(private AccountAccess $access) {}

    public function global(User $user): bool
    {
        return $this->access->permits($user, 'catalogue.manage');
    }

    /** @return list<int>|null A null scope covers all branches. */
    public function branchScope(User $user): ?array
    {
        return $this->global($user) ? null : $this->access->branchesWithPermission($user, 'catalogue.branch');
    }

    public function authorizeBranch(User $user, int $branchId): void
    {
        abort_unless($this->global($user) || $this->access->permits($user, 'catalogue.branch', $branchId), 404);
    }

    public function openOfferings(): Builder
    {
        return $this->publishedOfferings()->where('admission_sessions.opens_at', '<=', now());
    }

    public function publishedOfferings(): Builder
    {
        $now = now();

        return DB::table('admission_offerings')
            ->join('branches', 'branches.id', '=', 'admission_offerings.branch_id')
            ->join('courses', 'courses.id', '=', 'admission_offerings.course_id')
            ->join('admission_sessions', 'admission_sessions.id', '=', 'admission_offerings.admission_session_id')
            ->where('admission_offerings.is_active', true)->where('branches.is_active', true)->where('courses.is_active', true)
            ->whereNull('admission_sessions.archived_at')->where('admission_sessions.published_at', '<=', $now)
            ->where('admission_sessions.closes_at', '>', $now);
    }

    /** @return list<string> */
    public function publicationIssues(stdClass $session): array
    {
        $issues = [];
        $activeOffer = DB::table('admission_offerings as offers')->join('branches', 'branches.id', '=', 'offers.branch_id')
            ->join('courses', 'courses.id', '=', 'offers.course_id')->where('offers.admission_session_id', $session->id)
            ->where('offers.is_active', true)->where('branches.is_active', true)->where('courses.is_active', true)->exists();
        if (! $activeOffer) {
            $issues[] = 'missing_active_offer';
        }
        if (! $this->latestPublishedForm($session->id)) {
            $issues[] = 'missing_published_form';
        }
        if ($session->closes_at <= now()->toDateTimeString()) {
            $issues[] = 'session_expired';
        }

        return $issues;
    }

    public function latestPublishedForm(int $sessionId): ?stdClass
    {
        return DB::table('admission_form_versions')->where('admission_session_id', $sessionId)
            ->where('published_at', '<=', now())->latest('version')->first();
    }

    public function occupiedBatchSeats(): Builder
    {
        return DB::table('applications')->where('status', 'approved');
    }

    /**
     * @param  array{offering_id:int, branch_id:int, course_id:int, session_id:int, batch_id?:int|null}  $choices
     * @return array{offering_id:int, branch_id:int, course_id:int, session_id:int, batch_id:?int, form_version_id:int}
     */
    public function validateSelection(User $user, array $choices): array
    {
        if ($user->primary_branch_id !== $choices['branch_id']) {
            throw ValidationException::withMessages(['branch_id' => __('catalogue.registration_branch_required')]);
        }
        $offering = $this->openOfferings()->where('admission_offerings.id', $choices['offering_id'])
            ->where('admission_offerings.branch_id', $choices['branch_id'])->where('admission_offerings.course_id', $choices['course_id'])
            ->where('admission_offerings.admission_session_id', $choices['session_id'])
            ->first(['admission_offerings.capacity', 'admission_offerings.reserved_seats']);
        $version = $offering ? $this->latestPublishedForm($choices['session_id']) : null;
        if (! $offering || ! $version || $offering->capacity <= $offering->reserved_seats) {
            throw ValidationException::withMessages(['offering_id' => __('catalogue.offering_unavailable')]);
        }

        $batches = DB::table('batches')->where('admission_offering_id', $choices['offering_id'])->where('is_active', true);
        $batchId = $choices['batch_id'] ?? null;
        $batch = $batchId === null ? null : (clone $batches)->where('id', $batchId)->first();
        if (($batchId === null && $batches->exists()) || ($batchId !== null && (! $batch
            || $this->occupiedBatchSeats()->where('batch_id', $batchId)->count() >= $batch->capacity))) {
            throw ValidationException::withMessages(['batch_id' => __('catalogue.batch_unavailable')]);
        }

        return [
            'offering_id' => $choices['offering_id'], 'branch_id' => $choices['branch_id'], 'course_id' => $choices['course_id'],
            'session_id' => $choices['session_id'], 'batch_id' => $batchId, 'form_version_id' => $version->id,
        ];
    }

    public static function inputDate(string $value): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $value, 'Asia/Dhaka')->utc();
    }

    public static function sessionState(stdClass $session): string
    {
        $now = now()->toDateTimeString();

        return match (true) {
            $session->archived_at !== null => 'archived',
            $session->published_at === null || $session->published_at > $now => 'draft',
            $session->opens_at > $now => 'upcoming',
            $session->closes_at <= $now => 'closed',
            default => 'open',
        };
    }

    public static function minorUnits(string $amount): int
    {
        [$taka, $paisa] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $taka * 100 + (int) str_pad($paisa, 2, '0');
    }
}
