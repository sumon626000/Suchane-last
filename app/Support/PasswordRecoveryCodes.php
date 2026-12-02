<?php

namespace App\Support;

use App\Mail\PortalMessage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PasswordRecoveryCodes
{
    public function __construct(private AccountAccess $accounts, private OperationSignals $signals) {}

    public function send(string $login, ?string $previousChallenge): string
    {
        $challenge = bin2hex(random_bytes(32));
        $user = $this->accounts->find($login);
        $driver = config('mail.mailers.'.config('mail.default').'.transport');

        if (! $user?->is_active || ! ($driver === 'smtp' || ($driver === 'array' && ! app()->isProduction()))) {
            return $challenge;
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $ticket = DB::transaction(function () use ($user, $challenge, $code): ?array {
            $current = User::query()->lockForUpdate()->find($user->id);
            if (! $current?->is_active || $current->email !== $user->email || $current->auth_version !== $user->auth_version) {
                return null;
            }
            $query = DB::table('password_recovery_codes')->where('user_id', $current->id);
            $existing = (clone $query)->where('sent_at', '>', now()->subMinute())->first();
            if ($existing) {
                return ['previous' => $existing->challenge];
            }
            DB::table('password_recovery_codes')->updateOrInsert(['user_id' => $current->id], [
                'challenge' => $challenge, 'code_digest' => $this->digest($challenge, $code),
                'auth_version' => $current->auth_version, 'attempts' => 0, 'sent_at' => now(), 'expires_at' => now()->addMinutes(10),
            ]);

            return ['email' => $current->email, 'locale' => $current->preferredLocale()];
        }, 3);

        if (! $ticket) {
            return $challenge;
        }
        if (isset($ticket['previous'])) {
            return $previousChallenge === $ticket['previous'] ? $previousChallenge : $challenge;
        }

        try {
            $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'suchana.local';
            $sent = Mail::to($ticket['email'])->locale($ticket['locale'])->send(new PortalMessage(
                __('accounts.otp_subject', [], $ticket['locale']),
                __('accounts.otp_mail', ['code' => $code], $ticket['locale']),
                $challenge.'@'.$host,
            ));
            if ($sent !== null) {
                return $challenge;
            }
        } catch (Throwable) {
            // Only the failure category is recorded below.
        }

        DB::table('password_recovery_codes')->where('challenge', $challenge)->delete();
        $this->signals->record('mail_recovery_failure', route: 'password.code.send');

        return $challenge;
    }

    public function reset(string $challenge, string $code, string $password): bool
    {
        return DB::transaction(function () use ($challenge, $code, $password): bool {
            $lookup = DB::table('password_recovery_codes')->where('challenge', $challenge);
            $candidate = (clone $lookup)->first(['user_id']);
            $user = $candidate ? User::query()->lockForUpdate()->find($candidate->user_id) : null;
            $ticket = (clone $lookup)->lockForUpdate()->where('expires_at', '>', now())->where('attempts', '<', 5)->first();
            if (! $ticket || ! $user?->is_active || $user->auth_version !== $ticket->auth_version) {
                return false;
            }
            if (! hash_equals($ticket->code_digest, $this->digest($challenge, $code))) {
                $lookup->increment('attempts');

                return false;
            }

            $this->accounts->validatePasswordFor($user, $password);
            $user->forceFill(['password' => $password, 'remember_token' => null])->save();
            $this->accounts->revokeCredentials($user);
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $lookup->delete();
            $this->accounts->audit('account.password_reset', $user, $user);

            return true;
        }, 3);
    }

    private function digest(string $challenge, string $code): string
    {
        return hash_hmac('sha256', $challenge.'|'.$code, (string) config('app.key'));
    }
}
