<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $reference = $request->attributes->get('request_reference') ?? (string) Str::ulid();
        $request->attributes->set('request_reference', $reference);
        if (app()->isProduction() && ! $request->isSecure() && ! $request->is('up')) {
            abort(400);
        }

        [$path, $query] = array_pad(explode('?', $request->getRequestUri(), 2), 2, null);
        if ($request->isMethodSafe() && str_starts_with($path, '/') && str_contains($path, '//') && ! str_contains($path, '\\')) {
            $normalized = preg_replace('~/+~', '/', $path).($query === null ? '' : '?'.$query);
            $response = redirect()->away($normalized, 301, ['Cache-Control' => 'private, no-store']);
        } else {
            $response = $next($request);
        }
        $response->headers->set('X-Request-Id', $reference);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Content-Security-Policy', "default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");

        if ($request->routeIs('login', 'login.store', 'register', 'register.store', 'password.*', 'office.*', 'account.*', 'api.*', 'attendance.*', 'certificate.*', 'support.store')) {
            $response->headers->set('Cache-Control', 'private, no-store');
            $response->headers->set('Referrer-Policy', 'no-referrer');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }
        if ($request->isSecure() && app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }
}
