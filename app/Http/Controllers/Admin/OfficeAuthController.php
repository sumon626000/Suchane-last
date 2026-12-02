<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccountAccess;
use App\Support\LocalizedValues;
use App\Support\OfficeTotp;
use App\Support\SiteLanguage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OfficeAuthController extends Controller
{
    public function __construct(private AccountAccess $access, private OfficeTotp $totp) {}

    public function loginForm(Request $request): Response|RedirectResponse
    {
        if ($this->access->officeSession($request)) {
            return to_route('office.dashboard');
        }

        return $this->form('office_login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['login' => ['required', 'string', 'max:254'], 'password' => ['required', 'string', 'max:160']]);
        $user = $this->access->authenticate($credentials['login'], $credentials['password']);
        if (! $user || ! $this->access->officeEligible($user)) {
            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }

        Auth::guard('office')->logout();
        $request->session()->forget('office_auth_version');
        $request->session()->regenerate(true);
        $request->session()->put('office_pending', [
            'user_id' => $user->id, 'version' => $user->auth_version,
            'expires_at' => now()->addMinutes(5)->getTimestamp(),
            'secret' => $user->office_mfa_secret ? null : $this->totp->generateSecret(),
        ]);

        return to_route('office.challenge');
    }

    public function challenge(Request $request): Response|RedirectResponse
    {
        if (! $this->pendingUser($request)) {
            return to_route('office.login');
        }

        return $this->form('office_challenge', ['setupKey' => $request->session()->get('office_pending.secret')]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return to_route('office.login');
        }
        $verifiedVersion = $user->auth_version;
        $data = $request->validate(['code' => ['required', 'string', 'max:24']]);
        $code = trim(LocalizedValues::normalizeDigits($data['code']));
        $setupKey = $request->session()->get('office_pending.secret');
        $recoveryCodes = null;

        if (is_string($setupKey)) {
            $step = $this->totp->matchingStep($setupKey, $code);
            if ($step === null) {
                throw ValidationException::withMessages(['code' => __('accounts.invalid_code')]);
            }

            $recoveryCodes = DB::transaction(function () use ($user, $setupKey, $step): array {
                $enrolled = User::query()->whereKey($user->id)->where('is_active', true)
                    ->where('auth_version', $user->auth_version)->whereNull('office_mfa_secret')
                    ->update(['office_mfa_secret' => Crypt::encryptString($setupKey), 'office_mfa_last_step' => $step]);
                if ($enrolled !== 1) {
                    throw ValidationException::withMessages(['code' => __('accounts.invalid_code')]);
                }
                $this->access->audit('office.mfa_enrolled', $user, $user);

                return $this->totp->replaceRecoveryCodes($user);
            });
        } elseif (! $this->totp->verify($user, $code)) {
            throw ValidationException::withMessages(['code' => __('accounts.invalid_code')]);
        }

        $user->refresh();
        if ($user->auth_version !== $verifiedVersion || ! $this->access->officeEligible($user)) {
            $request->session()->forget('office_pending');

            return to_route('office.login');
        }
        Auth::guard('office')->login($user);
        $request->session()->forget('office_pending');
        $request->session()->regenerate(true);
        $request->session()->put('office_auth_version', $verifiedVersion);
        $request->session()->put(SiteLanguage::SessionKey, $user->preferredLocale());
        $this->access->audit('office.login', $user, $user);

        return $recoveryCodes !== null
            ? to_route('office.recovery')->with('office_plain_codes', $recoveryCodes)
            : to_route('office.dashboard');
    }

    public function recovery(Request $request): Response|RedirectResponse
    {
        $codes = $request->session()->pull('office_plain_codes');

        return $codes ? $this->form('office_recovery', ['codes' => $codes]) : to_route('office.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('office')->logout();
        $request->session()->forget(['office_auth_version', 'office_pending', 'office_plain_codes']);
        $request->session()->regenerate(true);

        return to_route('office.login');
    }

    private function pendingUser(Request $request): ?User
    {
        $ticket = $request->session()->get('office_pending', []);
        if (($ticket['expires_at'] ?? 0) < now()->getTimestamp()) {
            $request->session()->forget('office_pending');

            return null;
        }
        $user = User::find($ticket['user_id']);

        return $user && $user->auth_version === $ticket['version'] && $this->access->officeEligible($user) ? $user : null;
    }

    /** @param array<string, mixed> $data */
    private function form(string $screen, array $data = []): Response
    {
        return response()->view('accounts.form', ['screen' => $screen] + $data)
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }
}
