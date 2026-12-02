<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\AccountAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountSession
{
    public function __construct(private AccountAccess $access) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string $guard = 'web'): Response
    {
        $sessionGuard = Auth::guard($guard);
        $user = $sessionGuard->user();
        if ($guard === 'web' && $user instanceof User && $user->is_active && $sessionGuard->viaRemember()) {
            $request->session()->put('web_auth_version', $user->auth_version);
        }
        $allowed = $guard === 'office'
            ? $this->access->officeSession($request) !== null
            : $user instanceof User && $this->access->sessionMatches($request, $user, $guard) && ! $this->access->officeEligible($user);

        if (! $allowed) {
            if ($user) {
                $sessionGuard->logout();
                $request->session()->forget($guard.'_auth_version');
                $request->session()->regenerate(true);
            }

            if ($request->expectsJson()) {
                abort(401);
            }
            if ($guard === 'web' && $request->isMethod('GET') && $request->routeIs('account.admission-selection')) {
                $request->session()->put('resume_student_admission', true);
            }

            return redirect()->route($guard === 'office' ? 'office.login' : 'login');
        }

        Auth::shouldUse($guard);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
