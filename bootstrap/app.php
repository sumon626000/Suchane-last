<?php

use App\Http\Middleware\ApplyLanguagePreference;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\StartPageSession;
use App\Support\OperationSignals;
use App\Support\SiteLanguage;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Replit terminates TLS at its own proxy, both in the preview and in deployments.
        if ((env('APP_ENV') === 'local' && env('REPLIT_PREVIEW') === true) || env('REPLIT_HOSTED') === true) {
            $middleware->trustProxies(at: '*');
        }
        $middleware->append(SecurityHeaders::class);
        $middleware->encryptCookies(except: [SiteLanguage::CookieName]);
        $middleware->web(append: ApplyLanguagePreference::class, replace: [StartSession::class => StartPageSession::class]);
        $middleware->api(prepend: ApplyLanguagePreference::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'code', 'mfa_code', 'token', 'fields', 'file', 'note', 'credentials', 'student', 'message']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (ValidationException $exception, Request $request): void {
            if ($request->routeIs('register.store')) {
                $exception->redirectTo(route('register'));
            }
            if ($request->routeIs('account.profile.update', 'account.profile.update-legacy')) {
                $exception->redirectTo(route('account.profile'));
            }
        });
        $exceptions->report(function (Throwable $exception): void {
            if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() < 500) {
                return;
            }
            $request = app()->bound('request') ? request() : null;
            $reference = $request?->attributes->get('request_reference') ?? (string) Str::ulid();
            $request?->attributes->set('request_reference', $reference);
            app(OperationSignals::class)->record('http_failure', $reference, $request?->route()?->getName());
        })->stop();
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $status = $response->getStatusCode();
            $reference = $request->attributes->get('request_reference') ?? (string) Str::ulid();
            $response->headers->set('X-Request-Id', $reference);
            if ($status < 400) {
                if ($exception instanceof ValidationException && $request->hasSession()) {
                    $request->session()->flash('error_reference', $reference);
                }

                return $response;
            }
            $response->headers->remove('Content-Length');
            $response->headers->set('Cache-Control', 'private, no-store');
            $locale = $request->is('api/*') ? SiteLanguage::forApi($request) :
                (SiteLanguage::fromPreference($request->hasSession() ? $request->session()->get(SiteLanguage::SessionKey) : null)
                ?? SiteLanguage::fromPreference($request->cookie(SiteLanguage::CookieName))
                ?? SiteLanguage::fromPreference(app()->getLocale()) ?? SiteLanguage::Bangla);
            $response->headers->set('Content-Language', $locale->value);
            if ($request->expectsJson() || $request->is('api/*')) {
                $original = $status < 500 ? json_decode((string) $response->getContent(), true) : null;
                $message = __('errors.'.$status, [], $locale->value);
                $message = is_array($message) ? $message : __($status >= 500 ? 'errors.server' : 'errors.client', [], $locale->value);
                $payload = ['message' => $status === 422 && isset($original['message']) ? $original['message'] : $message['message'], 'reference' => $reference];
                if ($status === 422 && isset($original['errors'])) {
                    $payload['errors'] = $original['errors'];
                }
                $response->setContent(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                $response->headers->set('Content-Type', 'application/json');

                return $response;
            }
            $recovery = match (true) {
                $request->routeIs('account.ebt.*', 'payments.return') => 'application',
                $request->routeIs('office.*') => 'office',
                default => null,
            };
            $response->setContent(view('errors.localized', ['status' => $status, 'locale' => $locale->value, 'reference' => $reference, 'recovery' => $recovery])->render());
            $response->headers->set('Content-Type', 'text/html; charset=UTF-8');

            return $response;
        });
    })->create();
