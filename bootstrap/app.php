<?php

declare(strict_types=1);

use App\Http\Middleware\CloseStaleRuns;
use App\Http\Middleware\EnsureGuestToken;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetLocale;
use App\Support\Locales;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        // Railway's healthcheck target (railway.json → healthcheckPath).
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /*
         * Both environments put a reverse proxy in front of PHP: nginx
         * locally, Railway's edge in production. Without this, Laravel builds
         * http:// URLs behind Railway's TLS termination, which breaks the
         * Google OAuth redirect and every secure cookie.
         *
         * Trusting all proxies is correct on a PaaS, where the edge address is
         * not fixed. Read from config rather than env() so `config:cache`
         * cannot silently blank it.
         */
        $middleware->trustProxies(at: '*');

        /*
         * There is no `login` route — R1.2 deleted the kit's entire password
         * flow — but Laravel's `auth` middleware redirects unauthenticated
         * users to `route('login')` by default. That threw
         * RouteNotFoundException, so a guest opening /plays or /studio, or
         * POSTing a vote, got a 500 instead of a sign-in prompt.
         *
         * Sending them to Google directly is also what R7.8 asks for:
         * "Clicking either prompts Google sign-in."
         */
        $middleware->redirectGuestsTo(fn () => route('auth.google.redirect'));

        /*
         * R14.1 — PREPENDED, not appended. Validation messages and the AI
         * generator's failures are translated deep in the stack, so the
         * locale has to be set before anything can produce user-facing text.
         * Appending it would happen to work today and break the first time
         * something translates earlier in the chain.
         *
         * Prepending puts it ahead of EncryptCookies, which is why the locale
         * cookie is excluded from encryption below: before that middleware
         * runs, `$request->cookie()` hands back ciphertext, and SetLocale
         * would silently see an unsupported value and fall back to English on
         * every single request. The cookie holds a two-letter language code
         * that the visitor chose and can see in their own browser — there is
         * nothing in it to protect, and leaving it readable is what lets the
         * locale be known this early.
         */
        $middleware->encryptCookies(except: [Locales::COOKIE]);
        $middleware->web(prepend: [SetLocale::class]);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            // After Inertia, so a first-time visitor's token is already set
            // when props are shared on the next request.
            EnsureGuestToken::class,
            // R4.4 — must follow EnsureGuestToken: it needs the resolved
            // token to find a guest's stale runs.
            CloseStaleRuns::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        /*
         * R10.4 — render error statuses as an Inertia page, so a 403 or 404
         * keeps the top bar and the sidebar instead of dead-ending on
         * Laravel's own error page.
         *
         * Two deliberate exclusions:
         *
         *   1. JSON requests pass straight through. The play loop depends on
         *      real status codes — 403 for a run that is not yours, 409 for a
         *      finished one, 422 for a bad body, 429 for the throttle — and
         *      wrapping those in HTML would break every verdict.
         *
         *   2. Local development passes through too, because Laravel's own
         *      error page with its stack trace is far more useful than a
         *      polite message while building.
         */
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if ($request->expectsJson() || app()->environment('local')) {
                return $response;
            }

            $status = $response->getStatusCode();

            if (! in_array($status, [403, 404, 419, 429, 500, 503], strict: true)) {
                return $response;
            }

            return Inertia::render('Error', ['status' => $status])
                ->toResponse($request)
                ->setStatusCode($status);
        });
    })
    ->create();
