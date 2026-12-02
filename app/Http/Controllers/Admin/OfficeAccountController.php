<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AccountAccess;
use App\Support\ApplicationPayments;
use App\Support\LocalizedValues;
use App\Support\OfficeTotp;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OfficeAccountController extends Controller
{
    public function __construct(private AccountAccess $access, private OfficeTotp $totp) {}

    public function dashboard(Request $request): View
    {
        $actor = $request->user();
        $manageAccounts = $this->access->permits($actor, 'accounts.manage') || $this->access->branchesWithPermission($actor, 'accounts.manage') !== [];
        $paymentCount = $this->access->permits($actor, 'payments.manage')
            ? DB::table('payment_attempts')->whereIn('status', ApplicationPayments::Open)->count() : null;
        $operations = null;
        if ($this->access->permits($actor, 'operations.manage')) {
            $lastBackup = DB::table('operation_backups')->where('status', 'ready')->latest('finished_at')->value('finished_at');
            $operations = [
                'incidents' => DB::table('operation_incidents')->whereNull('resolved_at')->count(),
                'backup_at' => $lastBackup ? CarbonImmutable::parse($lastBackup, 'UTC')->tz('Asia/Dhaka') : null,
            ];
        }

        return view('accounts.office', [
            'screen' => 'office_dashboard', 'manageAccounts' => $manageAccounts, 'summary' => $this->access->officeSummary($actor),
            'paymentCount' => $paymentCount, 'operations' => $operations,
        ]);
    }

    public function settings(Request $request): View
    {
        return view('accounts.office', ['screen' => 'office_settings', 'account' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $request->merge(['email' => is_string($request->input('email')) ? strtolower(trim($request->input('email'))) : $request->input('email')]);
        $data = $request->validate([
            'action' => ['required', 'in:email,password,recovery'],
            'current_password' => ['required', 'current_password:office'],
            'code' => ['required', 'string', 'max:24'],
            'email' => ['exclude_unless:action,email', 'required', 'email', 'max:254', Rule::unique('users')->ignore($actor)],
            'password' => ['exclude_unless:action,password', 'required', 'confirmed', 'different:current_password', Password::min(12)->max(72)],
        ]);

        $codes = DB::transaction(function () use ($actor, $data): ?array {
            if (! $this->totp->verify($actor, trim(LocalizedValues::normalizeDigits($data['code'])), allowRecovery: false)) {
                throw ValidationException::withMessages(['code' => __('accounts.invalid_code')]);
            }
            if ($data['action'] === 'recovery') {
                $this->access->audit('office.recovery_rotated', $actor, $actor);

                return $this->totp->replaceRecoveryCodes($actor);
            }

            $oldEmail = $actor->email;
            $attributes = $data['action'] === 'email'
                ? ['email' => $data['email'], 'email_verified_at' => null]
                : ['password' => $data['password'], 'remember_token' => null];
            $actor->forceFill($attributes)->save();
            DB::table('password_reset_tokens')->where('email', $oldEmail)->delete();
            $this->access->revokeCredentials($actor);
            $this->access->audit('office.'.$data['action'].'_changed', $actor, $actor);

            return null;
        });
        $request->session()->regenerate(true);
        $request->session()->put('office_auth_version', $actor->auth_version);

        return $codes !== null
            ? to_route('office.recovery')->with('office_plain_codes', $codes)
            : to_route('office.settings')->with('success', __('portal.saved'));
    }

    public function audit(): View
    {
        $events = DB::table('audit_events')->orderByDesc('id')->paginate(25);

        return view('accounts.office', ['screen' => 'office_audit', 'events' => $events]);
    }
}
