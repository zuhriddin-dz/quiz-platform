<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * R14.1 — set the app's language for this request.
 *
 * It runs on every web request rather than only where a page renders, because
 * validation messages and the AI generator's failures are produced deep in
 * the stack and all of them go through the translator.
 *
 * Note it must run BEFORE anything that produces user-facing text. In
 * `bootstrap/app.php` it is prepended to the web group for exactly that
 * reason — appended, it would sit after the session middleware but still
 * ahead of the controller, which happens to work, and relying on "happens to
 * work" is how the guest-token ordering bug happened.
 */
final class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale(Locales::resolve($request));

        return $next($request);
    }
}
