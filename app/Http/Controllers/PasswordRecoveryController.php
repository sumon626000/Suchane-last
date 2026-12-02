<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AccountAccess;
use App\Support\LocalizedValues;
use App\Support\PasswordRecoveryCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordRecoveryController extends Controller
{
    public function __construct(private AccountAccess $access) {}

    public function requestForm(): View
    {
        return view('accounts.form', ['screen' => 'forgot']);
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:254']]);
        $account = $this->access->find($data['login']);
        if ($account?->is_active) {
            Password::sendResetLink(['email' => $account->email, 'is_active' => true]);
        }

        return to_route('password.request')->with('success', __('accounts.reset_sent'));
    }

    public function resetForm(Request $request, string $token): View
    {
        $email = $request->query('email');

        return view('accounts.form', ['screen' => 'reset', 'token' => $token, 'email' => is_string($email) ? $email : '']);
    }

    public function sendCode(Request $request, PasswordRecoveryCodes $codes): RedirectResponse
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:254']]);
        $request->session()->put('password_code_challenge', $codes->send(
            $data['login'], $request->session()->get('password_code_challenge'),
        ));

        return to_route('password.code.form')->with('success', __('accounts.otp_sent'));
    }

    public function codeForm(Request $request): View|RedirectResponse
    {
        return $request->session()->has('password_code_challenge')
            ? view('accounts.form', ['screen' => 'reset_code'])
            : to_route('password.request');
    }

    public function resetByCode(Request $request, PasswordRecoveryCodes $codes): RedirectResponse
    {
        $request->merge(['code' => is_string($request->input('code')) ? trim(LocalizedValues::normalizeDigits($request->input('code'))) : null]);
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^[0-9]{6}$/D'],
            'password' => ['required', 'confirmed', PasswordRules::min(AccountAccess::StudentPasswordMinimum)->max(72)],
        ]);
        $challenge = $request->session()->get('password_code_challenge');
        if (! is_string($challenge) || ! $codes->reset($challenge, $data['code'], $data['password'])) {
            throw ValidationException::withMessages(['code' => __('accounts.otp_invalid')]);
        }

        $request->session()->forget('password_code_challenge');
        $request->session()->regenerate(true);

        return to_route('login')->with('success', __('accounts.password_updated'));
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'token' => ['required', 'string', 'max:120'],
            'password' => ['required', 'confirmed', PasswordRules::min(AccountAccess::StudentPasswordMinimum)->max(72)],
        ]);
        $status = DB::transaction(function () use ($data): string {
            $account = User::query()->where('email', $data['email'])->where('is_active', true)->lockForUpdate()->first();
            if (! $account) {
                return Password::InvalidToken;
            }

            return Password::reset($data + ['is_active' => true], function (User $user, string $password): void {
                $this->access->validatePasswordFor($user, $password);
                $user->forceFill(['password' => $password, 'remember_token' => null])->save();
                $this->access->revokeCredentials($user);
                $this->access->audit('account.password_reset', $user, $user);
            });
        });
        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => __('accounts.reset_invalid')]);
        }

        return to_route('login')->with('success', __('accounts.password_updated'));
    }
}
