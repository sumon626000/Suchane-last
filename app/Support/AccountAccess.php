<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\Rules\Password;

class AccountAccess
{
    public const int StudentPasswordMinimum = 6;

    public function find(string $login): ?User
    {
        $value = strtolower(trim(LocalizedValues::normalizeDigits($login)));
        $mobile = $this->mobile($value);
        $column = str_contains($value, '@') ? 'email' : (ctype_digit($mobile) ? 'mobile' : 'username');

        return User::query()->where($column, $column === 'mobile' ? $mobile : $value)->first();
    }

    public function mobile(string $value): string
    {
        $digits = preg_replace('/[\s-]+/', '', LocalizedValues::normalizeDigits(trim($value)));

        return (string) preg_replace('/^(?:\+?88)(?=01\d{9}$)/', '', $digits);
    }

    public function authenticate(string $login, string $password): ?User
    {
        return (new Timebox)->call(function (Timebox $timebox) use ($login, $password): ?User {
            $user = $this->find($login);
            if (! $user || ! Hash::check($password, $user->password) || ! $user->is_active) {
                return null;
            }

            $timebox->returnEarly();

            return $user;
        }, 350000);
    }

    public function permits(User $user, string $permission, ?int $branchId = null): bool
    {
        return $user->is_active && ($this->permissionQuery('role_user', $user, $permission)->exists()
            || ($branchId !== null && $this->permissionQuery('branch_role_user', $user, $permission)->where('branch_role_user.branch_id', $branchId)->exists()));
    }

    public function officeEligible(User $user): bool
    {
        return $user->is_active && $this->officeAssigned($user);
    }

    public function officeAssigned(User $user): bool
    {
        return $this->permissionQuery('role_user', $user, 'office.access')->exists()
            || $this->permissionQuery('branch_role_user', $user, 'office.access')->exists();
    }

    public function officeSession(Request $request): ?User
    {
        $user = Auth::guard('office')->user();

        return $user instanceof User && $user->office_mfa_last_step !== null && $user->office_mfa_secret !== null
            && $this->sessionMatches($request, $user, 'office') && $this->officeEligible($user) ? $user : null;
    }

    public function sessionMatches(Request $request, User $user, string $guard): bool
    {
        return $user->is_active && $user->auth_version === $request->session()->get($guard.'_auth_version');
    }

    /** @return list<int> */
    public function branchesWithPermission(User $user, string $permission): array
    {
        return $this->permissionQuery('branch_role_user', $user, $permission)->distinct()->pluck('branch_role_user.branch_id')->all();
    }

    public function hasGlobalRole(User $user, string $role): bool
    {
        return DB::table('role_user')->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('role_user.user_id', $user->id)->where('roles.code', $role)->exists();
    }

    public function passwordMinimum(User $user): int
    {
        return $this->hasGlobalRole($user, 'student') && ! $this->officeAssigned($user) && ! $this->hasGlobalRole($user, 'trainer')
            ? self::StudentPasswordMinimum : 12;
    }

    public function validatePasswordFor(User $user, string $password): void
    {
        Validator::make(['password' => $password], ['password' => [Password::min($this->passwordMinimum($user))->max(72)]])->validate();
    }

    public function revokeCredentials(User $user): void
    {
        User::query()->whereKey($user->id)->increment('auth_version', 1, ['remember_token' => null]);
        DB::table('account_api_tokens')->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
        $user->refresh();
    }

    public function audit(string $action, ?User $actor = null, ?User $subject = null, ?string $resource = null, ?int $resourceId = null): void
    {
        DB::table('audit_events')->insert([
            'actor_id' => $actor?->id, 'action' => $action, 'subject_type' => $subject ? 'user' : $resource,
            'subject_id' => $subject?->id ?? $resourceId, 'created_at' => now(),
            'request_reference' => request()->attributes->get('request_reference') ?? (string) Str::ulid(),
            'context' => json_encode(['outcome' => 'succeeded'], JSON_THROW_ON_ERROR),
        ]);
    }

    /** @return array{courses:int,students:int,applications:int,pending:int,branches:int,certificates:int}|null */
    public function officeSummary(User $actor, bool $submittedOnly = false): ?array
    {
        $global = $this->permits($actor, 'reports.read');
        $branchIds = $this->branchesWithPermission($actor, 'reports.read');
        if (! $global && $branchIds === []) {
            return null;
        }

        $applications = DB::table('applications')->join('admission_offerings', 'admission_offerings.id', '=', 'applications.admission_offering_id');
        $students = DB::table('users')->join('role_user', 'role_user.user_id', '=', 'users.id')->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('roles.code', 'student');
        $branches = DB::table('branches');
        $courses = DB::table('courses');
        $certificates = DB::table('certificates');
        $pending = ['pending', 'submitted', 'under_review'];
        if ($submittedOnly) {
            $applications->whereNotNull('applications.submitted_at')->where('applications.status', '!=', 'draft');
            $pending = ['pending', 'submitted'];
        }
        if (! $global) {
            $applications->whereIn('admission_offerings.branch_id', $branchIds);
            $students->whereIn('users.primary_branch_id', $branchIds);
            $branches->whereIn('id', $branchIds);
            $courses->whereIn('id', DB::table('admission_offerings')->select('course_id')->whereIn('branch_id', $branchIds));
            $certificates->whereIn('application_id', (clone $applications)->select('applications.id'));
        }

        return [
            'courses' => $courses->count(), 'students' => $students->count(), 'applications' => $applications->count(),
            'pending' => $applications->whereIn('applications.status', $pending)->count(),
            'branches' => $branches->count(), 'certificates' => $certificates->count(),
        ];
    }

    private function permissionQuery(string $assignment, User $user, string $permission): Builder
    {
        return DB::table($assignment)->join('permission_role', 'permission_role.role_id', '=', $assignment.'.role_id')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->where($assignment.'.user_id', $user->id)->where('permissions.code', $permission);
    }
}
