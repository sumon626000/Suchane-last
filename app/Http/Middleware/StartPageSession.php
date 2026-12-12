<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Symfony\Component\HttpFoundation\Response;

class StartPageSession extends StartSession
{
    private const string PageResponse = 'session.page_response';

    protected function handleStatefulRequest(Request $request, $session, Closure $next): Response
    {
        return parent::handleStatefulRequest($request, $session, function (Request $request) use ($next): Response {
            $response = $next($request);

            $contentType = strtolower(trim(explode(';', $response->headers->get('Content-Type', ''), 2)[0]));
            $disposition = strtolower(trim(explode(';', $response->headers->get('Content-Disposition', ''), 2)[0]));

            $request->attributes->set(self::PageResponse, $response->isSuccessful()
                && in_array($contentType, ['text/html', 'application/xhtml+xml'], true)
                && $disposition !== 'attachment');

            if (in_array($contentType, ['text/html', 'application/xhtml+xml'], true)) {
                $response->headers->set('Cache-Control', 'private, no-store');
                $response->headers->set('X-LiteSpeed-Cache-Control', 'no-cache');
                $response->setVary('Cookie', false);
            }

            return $response;
        });
    }

    protected function storeCurrentUrl($request, $session): void
    {
        if (! $request->attributes->getBoolean(self::PageResponse)
            || in_array($request->headers->get('Sec-Fetch-Dest'), ['image', 'script', 'style', 'font', 'audio', 'video'], true)) {
            return;
        }

        parent::storeCurrentUrl($request, $session);
    }
}
