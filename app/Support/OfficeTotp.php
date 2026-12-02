<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class OfficeTotp
{
    private const string Alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(): string
    {
        $secret = '';
        foreach (unpack('C*', random_bytes(32)) as $byte) {
            $secret .= self::Alphabet[$byte & 31];
        }

        return $secret;
    }

    public function matchingStep(string $secret, string $code): ?int
    {
        if (! preg_match('/^\d{6}$/D', $code)) {
            return null;
        }

        $current = intdiv(now()->getTimestamp(), 30);
        foreach ([$current, $current - 1, $current + 1] as $step) {
            if (hash_equals($this->code($secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    public function verify(User $user, string $code, bool $allowRecovery = true): bool
    {
        if ($user->office_mfa_secret === null) {
            return false;
        }

        $step = $this->matchingStep($user->office_mfa_secret, $code);
        if ($step !== null) {
            return User::query()->whereKey($user->id)->where('auth_version', $user->auth_version)->where('is_active', true)
                ->where('office_mfa_last_step', '<', $step)->update(['office_mfa_last_step' => $step]) === 1;
        }

        return $allowRecovery && preg_match('/^[A-Fa-f0-9]{24}$/D', $code)
            && DB::table('office_recovery_codes')->where('user_id', $user->id)
                ->whereExists(fn ($query) => $query->selectRaw('1')->from('users')->where('id', $user->id)
                    ->where('auth_version', $user->auth_version)->where('is_active', true))
                ->where('code_digest', hash('sha256', strtolower($code)))->delete() === 1;
    }

    /** @return list<string> */
    public function replaceRecoveryCodes(User $user): array
    {
        $codes = [];
        for ($index = 0; $index < 8; $index++) {
            $codes[] = bin2hex(random_bytes(12));
        }

        DB::table('office_recovery_codes')->where('user_id', $user->id)->delete();
        DB::table('office_recovery_codes')->insert(array_map(
            fn (string $code): array => ['user_id' => $user->id, 'code_digest' => hash('sha256', $code)],
            $codes,
        ));

        return $codes;
    }

    private function code(string $secret, int $step): string
    {
        $bits = '';
        foreach (str_split($secret) as $character) {
            $bits .= str_pad(decbin((int) strpos(self::Alphabet, $character)), 5, '0', STR_PAD_LEFT);
        }
        $key = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $key .= chr(bindec($chunk));
            }
        }

        $digest = hash_hmac('sha1', pack('J', $step), $key, true);
        $offset = ord($digest[19]) & 15;
        $number = unpack('N', substr($digest, $offset, 4))[1] & 0x7FFFFFFF;

        return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
    }
}
