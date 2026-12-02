<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccountAccess;
use Illuminate\Database\ForeignKeyConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OfficeUsersController extends Controller
{
    public function __construct(private AccountAccess $access) {}

    public function index(Request $request): View
    {
        $actor = $request->user();
        $global = $this->access->permits($actor, 'accounts.manage');
        $scope = $this->access->branchesWithPermission($actor, 'accounts.manage');
        abort_unless($global || $scope !== [], 403);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:active,inactive'],
            'branch' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = User::query()->whereKeyNot($actor->id)->select(['id', 'name', 'email', 'username', 'mobile', 'primary_branch_id', 'is_active']);
        if (! $global) {
            $query->whereIn('primary_branch_id', $scope)->whereNotExists(function ($roles): void {
                $roles->selectRaw('1')->from('role_user')->join('roles', 'roles.id', '=', 'role_user.role_id')
                    ->whereColumn('role_user.user_id', 'users.id')->whereIn('roles.code', ['admin', 'portal-editor']);
            })->whereNotExists(function ($roles): void {
                $roles->selectRaw('1')->from('branch_role_user')->join('roles', 'roles.id', '=', 'branch_role_user.role_id')
                    ->whereColumn('branch_role_user.user_id', 'users.id')->where('roles.code', 'branch-manager');
            });
        }
        if (filled($filters['search'] ?? null)) {
            $pattern = '%'.$filters['search'].'%';
            $query->where(fn ($matches) => $matches->where('name', 'like', $pattern)->orWhere('username', 'like', $pattern)
                ->orWhere('email', 'like', $pattern)->orWhere('mobile', 'like', $pattern));
        }
        if (filled($filters['status'] ?? null)) {
            $query->where('is_active', $filters['status'] === 'active');
        }
        if (filled($filters['branch'] ?? null)) {
            $query->where('primary_branch_id', $filters['branch']);
        }
        $accounts = $query->orderBy('name')->orderBy('id')->paginate(20)->withQueryString();
        $branches = DB::table('branches')->when(! $global, fn ($query) => $query->whereIn('id', $scope))->orderBy('position')->get()->keyBy('id');

        return view('accounts.office', [
            'screen' => 'office_accounts', 'accounts' => $accounts, 'global' => $global, 'branches' => $branches, 'filters' => $filters,
        ]);
    }

    public function update(Request $request, User $account): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeAccount($actor, $account);
        $data = $request->validate([
            'action' => ['required', 'in:activate,deactivate,reset,role'],
            'role' => ['required_if:action,role', 'nullable', 'in:student,trainer,portal-editor,branch-manager'],
            'branch_id' => ['required_if:role,branch-manager,trainer', 'nullable', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
        ]);
        if ($data['action'] === 'reset') {
            abort_unless($account->is_active, 409);
            Password::sendResetLink(['email' => $account->email, 'is_active' => true]);
            $this->access->audit('office.reset_requested', $actor, $account);

            return to_route('office.users')->with('success', __('accounts.reset_sent'));
        }

        DB::transaction(function () use ($actor, $account, $data): void {
            $target = User::query()->lockForUpdate()->findOrFail($account->id);
            $this->authorizeAccount($actor, $target);
            if ($data['action'] === 'role') {
                abort_unless($this->access->permits($actor, 'accounts.manage'), 403);
                if (($data['role'] !== 'trainer' || (int) ($data['branch_id'] ?? 0) !== $target->primary_branch_id)
                    && DB::table('batches')->where('trainer_id', $target->id)->where('is_active', true)->exists()) {
                    throw ValidationException::withMessages(['role' => __('catalogue.active_trainer_batches')]);
                }
                $roleId = DB::table('roles')->where('code', $data['role'])->value('id');
                DB::table('role_user')->where('user_id', $target->id)->delete();
                DB::table('branch_role_user')->where('user_id', $target->id)->delete();
                $assignment = ['user_id' => $target->id, 'role_id' => $roleId];
                if ($data['role'] === 'branch-manager') {
                    DB::table('branch_role_user')->insert($assignment + ['branch_id' => $data['branch_id']]);
                } else {
                    DB::table('role_user')->insert($assignment);
                    if (in_array($data['role'], ['student', 'trainer'], true) && isset($data['branch_id'])) {
                        $target->forceFill(['primary_branch_id' => $data['branch_id']])->save();
                    }
                }
            } else {
                $target->forceFill(['is_active' => $data['action'] === 'activate', 'remember_token' => null])->save();
                DB::table('password_reset_tokens')->where('email', $target->email)->delete();
            }
            $this->access->revokeCredentials($target);
            $this->access->audit('office.account_'.$data['action'], $actor, $target);
        });

        return to_route('office.users')->with('success', __('portal.saved'));
    }

    public function remove(Request $request, User $account): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeAccount($actor, $account);
        abort_unless($this->access->permits($actor, 'accounts.manage'), 403);
        $request->validate(['confirmation' => ['accepted'], 'current_password' => ['required', 'current_password:office']]);

        try {
            $path = DB::transaction(function () use ($actor, $account): ?string {
                $target = User::query()->lockForUpdate()->findOrFail($account->id);
                $this->authorizeAccount($actor, $target);
                if ($target->is_active || ! $this->access->hasGlobalRole($target, 'student')
                    || DB::table('support_requests')->where('requester_id', $target->id)->exists()) {
                    throw ValidationException::withMessages(['confirmation' => __('accounts.retain_account')]);
                }

                $this->access->audit('office.account_removed', $actor, $target);
                DB::table('password_reset_tokens')->where('email', $target->email)->delete();
                DB::table('sessions')->where('user_id', $target->id)->delete();
                $target->delete();

                return $target->profile_photo_path;
            });
        } catch (ForeignKeyConstraintViolationException) {
            throw ValidationException::withMessages(['confirmation' => __('accounts.retain_account')]);
        }
        if ($path) {
            Storage::disk('local')->delete($path);
        }

        return to_route('office.users')->with('success', __('portal.saved'));
    }

    private function authorizeAccount(User $actor, User $target): void
    {
        abort_if($actor->is($target) || $this->access->hasGlobalRole($target, 'admin'), 404);
        $global = $this->access->permits($actor, 'accounts.manage');
        abort_unless($global || ($this->access->permits($actor, 'accounts.manage', $target->primary_branch_id) && ! $this->access->officeAssigned($target)), 404);
    }
}
