<?php

namespace App\Http\Middleware;

use Illuminate\Session\Middleware\StartSession;

class StartPageSession extends StartSession
{
    protected function storeCurrentUrl($request, $session): void
    {
        if ($request->routeIs('portal.media', 'account.photo', 'certificate.pdf', 'pwa.android', 'portal.demo-download')
            || in_array($request->headers->get('Sec-Fetch-Dest'), ['image', 'script', 'style', 'font', 'audio', 'video'], true)) {
            return;
        }

        parent::storeCurrentUrl($request, $session);
    }
}
