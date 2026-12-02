<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class AcademicAttendance
{
    public const array Statuses = ['present', 'late', 'absent'];

    public function __construct(private AccountAccess $access) {}

    public function trainerBatches(User $actor): Builder
    {
        abort_unless($actor->is_active && $this->access->hasGlobalRole($actor, 'trainer'), 403);

        return $this->batches()->where('batches.trainer_id', $actor->id)->where('batches.is_active', true)
            ->where('admission_offerings.branch_id', $actor->primary_branch_id);
    }

    public function batches(): Builder
    {
        return DB::table('batches')->join('admission_offerings', 'admission_offerings.id', '=', 'batches.admission_offering_id')
            ->join('courses', 'courses.id', '=', 'admission_offerings.course_id')
            ->join('branches', 'branches.id', '=', 'admission_offerings.branch_id');
    }

    public function eligible(int $batch): Builder
    {
        return DB::table('users')->where('users.is_active', true)
            ->whereExists(function (Builder $applications) use ($batch): void {
                $applications->selectRaw('1')->from('applications')->whereColumn('applications.applicant_id', 'users.id')
                    ->where('applications.batch_id', $batch)->where('applications.status', 'approved');
            })
            ->whereExists(function (Builder $roles): void {
                $roles->selectRaw('1')->from('role_user')->join('roles', 'roles.id', '=', 'role_user.role_id')
                    ->whereColumn('role_user.user_id', 'users.id')->where('roles.code', 'student');
            });
    }

    /** @param array<int|string,string|null> $marks */
    public function mark(User $actor, int $batch, string $date, int $slot, array $marks): void
    {
        DB::transaction(function () use ($actor, $batch, $date, $slot, $marks): void {
            $this->batchForTrainer($actor, $batch, lock: true);
            $ids = array_keys($marks);
            $eligible = $this->eligible($batch)->whereIn('users.id', $ids)->pluck('users.id')->map(fn ($id) => (string) $id);
            if ($eligible->count() !== count($ids)) {
                throw ValidationException::withMessages(['marks' => __('academic.roster_changed')]);
            }
            $session = $this->session($actor, $batch, $date, $slot);
            $changed = false;
            foreach ($marks as $student => $status) {
                $changed = $this->record($session->id, (int) $student, $status, $actor->id, 'manual') || $changed;
            }
            if ($changed) {
                $this->access->audit('attendance.marked', $actor, resource: 'attendance_sessions', resourceId: $session->id);
            }
        }, 5);
    }

    public function open(User $actor, int $batch, int $slot, int $minutes, int $lateAfter): string
    {
        return DB::transaction(function () use ($actor, $batch, $slot, $minutes, $lateAfter): string {
            $this->batchForTrainer($actor, $batch, lock: true);
            $session = $this->session($actor, $batch, today('Asia/Dhaka')->toDateString(), $slot);
            $code = bin2hex(random_bytes(16));
            DB::table('attendance_sessions')->where('id', $session->id)->update([
                'check_in_digest' => hash('sha256', $code), 'encrypted_code' => Crypt::encryptString($code), 'check_in_opened_by' => $actor->id,
                'late_after' => now()->addMinutes($lateAfter), 'check_in_closes_at' => now()->addMinutes($minutes),
                'updated_at' => now(),
            ]);
            $this->access->audit('attendance.qr_opened', $actor, resource: 'attendance_sessions', resourceId: $session->id);

            return $code;
        }, 5);
    }

    public function close(User $actor, int $batch, int $slot): void
    {
        DB::transaction(function () use ($actor, $batch, $slot): void {
            $this->batchForTrainer($actor, $batch, lock: true);
            DB::table('attendance_sessions')->where('batch_id', $batch)->where('slot', $slot)->where('session_date', today('Asia/Dhaka')->toDateString())
                ->update(['check_in_digest' => null, 'encrypted_code' => null, 'check_in_opened_by' => null, 'check_in_closes_at' => now(), 'updated_at' => now()]);
        }, 5);
    }

    public function currentCode(User $actor, int $batch, string $date, int $slot): ?string
    {
        $this->batchForTrainer($actor, $batch);
        $encrypted = DB::table('attendance_sessions')->where('batch_id', $batch)->where('session_date', $date)->where('slot', $slot)
            ->where('check_in_opened_by', $actor->id)->where('check_in_closes_at', '>', now())->value('encrypted_code');

        return $encrypted ? Crypt::decryptString($encrypted) : null;
    }

    public function checkIn(User $student, string $code): string
    {
        abort_unless($this->access->hasGlobalRole($student, 'student'), 403);

        return DB::transaction(function () use ($student, $code): string {
            $initial = DB::table('attendance_sessions')->where('check_in_digest', hash('sha256', $code))->first();
            if (! $initial) {
                $this->unavailable();
            }
            $batch = DB::table('batches')->where('is_active', true)->lockForUpdate()->find($initial->batch_id);
            $session = DB::table('attendance_sessions')->where('check_in_digest', hash('sha256', $code))
                ->where('check_in_closes_at', '>', now())->lockForUpdate()->find($initial->id);
            if (! $batch || ! $session || ! $this->eligible($batch->id)->where('users.id', $student->id)->exists()) {
                $this->unavailable();
            }
            $trainer = $batch->trainer_id ? User::query()->find($batch->trainer_id) : null;
            $branch = DB::table('admission_offerings')->where('id', $batch->admission_offering_id)->value('branch_id');
            if (! $trainer?->is_active || $trainer->id !== (int) $session->check_in_opened_by
                || $trainer->primary_branch_id !== (int) $branch || ! $this->access->hasGlobalRole($trainer, 'trainer')) {
                $this->unavailable();
            }
            $prior = DB::table('attendance_marks')->where('attendance_session_id', $session->id)->where('student_id', $student->id)->value('status');
            if ($prior !== null) {
                return $prior;
            }
            $status = $session->late_after && $session->late_after <= now()->toDateTimeString() ? 'late' : 'present';
            $this->record($session->id, $student->id, $status, $student->id, 'qr');

            return $status;
        }, 5);
    }

    public function batchForTrainer(User $actor, int $batch, bool $lock = false): stdClass
    {
        $query = $this->trainerBatches($actor)->where('batches.id', $batch);

        return ($lock ? $query->lockForUpdate() : $query)->first([
            'batches.id', 'batches.title_bn', 'batches.title_en', 'courses.title_bn as course_bn', 'courses.title_en as course_en',
        ]) ?? abort(404);
    }

    public function records(): Builder
    {
        return DB::table('attendance_marks')->join('attendance_sessions', 'attendance_sessions.id', '=', 'attendance_marks.attendance_session_id')
            ->join('batches', 'batches.id', '=', 'attendance_sessions.batch_id')
            ->join('admission_offerings', 'admission_offerings.id', '=', 'batches.admission_offering_id')
            ->join('courses', 'courses.id', '=', 'admission_offerings.course_id')
            ->join('branches', 'branches.id', '=', 'admission_offerings.branch_id');
    }

    private function session(User $actor, int $batch, string $date, int $slot): stdClass
    {
        $identity = ['batch_id' => $batch, 'session_date' => $date, 'slot' => $slot];
        DB::table('attendance_sessions')->insertOrIgnore($identity + ['created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('attendance_sessions')->where($identity)->lockForUpdate()->first();
    }

    private function record(int $session, int $student, string $status, int $actor, string $source): bool
    {
        $identity = ['attendance_session_id' => $session, 'student_id' => $student];
        $previous = DB::table('attendance_marks')->where($identity)->first();
        if ($previous?->status === $status) {
            return false;
        }
        $values = ['recorded_by' => $actor, 'status' => $status, 'source' => $source, 'recorded_at' => now(), 'updated_at' => now()];
        if ($previous) {
            DB::table('attendance_marks')->where('id', $previous->id)->update($values);
            $id = $previous->id;
        } else {
            $id = DB::table('attendance_marks')->insertGetId($identity + $values + ['created_at' => now()]);
        }
        DB::table('attendance_changes')->insert([
            'attendance_mark_id' => $id, 'actor_id' => $actor, 'previous_status' => $previous?->status,
            'resulting_status' => $status, 'source' => $source, 'created_at' => now(),
        ]);

        return true;
    }

    private function unavailable(): never
    {
        throw ValidationException::withMessages(['token' => __('academic.invalid_code')]);
    }
}
