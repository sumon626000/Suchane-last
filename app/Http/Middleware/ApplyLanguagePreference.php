<?php

namespace App\Http\Middleware;

use App\Support\AccountAccess;
use App\Support\SiteLanguage;
use Closure;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class ApplyLanguagePreference
{
    public function __construct(private AccountAccess $access) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            $locale = SiteLanguage::forApi($request);
            app()->setLocale($locale->value);
            $response = $next($request);
            $response->headers->set('Content-Language', $locale->value);

            return $response;
        }

        $account = $request->routeIs('office.*', 'portal-admin.*', 'catalogue.*') ? $this->access->officeSession($request) : $request->user();
        $locale = SiteLanguage::fromPreference($request->session()->get(SiteLanguage::SessionKey))
            ?? ($account instanceof HasLocalePreference ? SiteLanguage::fromPreference($account->preferredLocale()) : null)
            ?? SiteLanguage::fromPreference($request->cookie(SiteLanguage::CookieName))
            ?? SiteLanguage::Bangla;
        app()->setLocale($locale->value);

        $response = $next($request);
        $locale = SiteLanguage::from(app()->getLocale());
        $response->headers->set('Content-Language', $locale->value);

        if ($request->cookie(SiteLanguage::CookieName) !== $locale->value) {
            Cookie::queue(Cookie::make(SiteLanguage::CookieName, $locale->value, 525600, '/', null, $request->isSecure(), true, false, 'lax'));
        }

        return $response;
    }
}
