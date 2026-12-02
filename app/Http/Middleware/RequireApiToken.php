<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\AccountAccess;
use App\Support\AccountApiTokens;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RequireApiToken
{
    public function __construct(private AccountAccess $access, private AccountApiTokens $tokens) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, ?string $scope = null, string $ability = 'session.read'): Response
    {
        $plain = $request->bearerToken();
        abort_unless(is_string($plain) && preg_match('/^[a-f0-9]{64}$/D', $plain), 401);
        $token = DB::table('account_api_tokens')->where('token_digest', hash('sha256', $plain))
            ->whereNull('revoked_at')->where('expires_at', '>', now())->first();
        abort_unless($token, 401);
        $user = User::query()->whereKey($token->user_id)->where('is_active', true)->where('auth_version', $token->auth_version)->first();
        abort_unless($user && ($token->scope !== 'office' || $this->access->officeEligible($user)), 401);
        abort_if(($scope !== null && $token->scope !== $scope) || ! in_array($ability, $this->tokens->abilities($token), true)
            || ! $this->tokens->allows($user, $ability), 403);

        $request->attributes->set('account_token_id', $token->id);
        $request->setUserResolver(fn (): User => $user);
        DB::table('account_api_tokens')->where('id', $token->id)->whereNull('revoked_at')
            ->where(fn ($query) => $query->whereNull('last_used_at')->orWhere('last_used_at', '<', now()->subMinute()))
            ->update(['last_used_at' => now()]);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
