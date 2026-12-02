<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class AccountApiTokens
{
    public const array OfficeAbilities = ['stats.read', 'applications.read'];

    public function __construct(private AccountAccess $access) {}

    public function allows(User $actor, string $ability): bool
    {
        if ($ability === 'session.read') {
            return $actor->is_active;
        }
        $permission = match ($ability) {
            'stats.read' => 'reports.read',
            'applications.read' => 'applications.review',
            default => null,
        };

        return $permission && $this->access->hasGlobalRole($actor, 'admin') && $this->access->permits($actor, $permission);
    }

    /** @return list<string> */
    public function abilities(stdClass $token): array
    {
        return $token->abilities === null ? ['session.read', ...($token->scope === 'office' ? ['stats.read'] : [])]
            : (json_decode($token->abilities, true) ?: []);
    }

    /** @param list<string> $requested */
    public function issue(User $user, bool $office, CarbonInterface $expires, string $label, array $requested): string
    {
        return DB::transaction(function () use ($user, $office, $expires, $label, $requested): string {
            $current = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($current->is_active && $current->auth_version === $user->auth_version
                && $office === $this->access->officeEligible($current), 401);
            $tokens = DB::table('account_api_tokens')->where('user_id', $current->id);
            if ($tokens->whereNull('revoked_at')->where('expires_at', '>', now())->count() >= 20) {
                throw ValidationException::withMessages(['label' => __('api_contract.token_limit')]);
            }
            $abilities = ['session.read', ...array_filter($requested, fn (string $ability): bool => $office && $this->allows($current, $ability))];
            $secret = bin2hex(random_bytes(32));
            $id = DB::table('account_api_tokens')->insertGetId([
                'user_id' => $current->id, 'token_digest' => hash('sha256', $secret), 'scope' => $office ? 'office' : 'web',
                'auth_version' => $current->auth_version, 'label' => $label,
                'abilities' => json_encode(array_values(array_unique($abilities)), JSON_THROW_ON_ERROR),
                'expires_at' => $expires, 'created_at' => now(),
            ]);
            $this->access->audit('api.token_issued', $current, resource: 'account_api_tokens', resourceId: $id);

            return $secret;
        }, 5);
    }

    public function revoke(User $owner, int $id): void
    {
        DB::transaction(function () use ($owner, $id): void {
            $token = DB::table('account_api_tokens')->where('user_id', $owner->id)->where('id', $id);
            abort_unless((clone $token)->exists(), 404);
            if ($token->whereNull('revoked_at')->update(['revoked_at' => now()]) === 1) {
                $this->access->audit('api.token_revoked', $owner, resource: 'account_api_tokens', resourceId: $id);
            }
        }, 5);
    }
}
