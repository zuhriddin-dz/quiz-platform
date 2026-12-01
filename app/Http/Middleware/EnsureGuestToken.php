<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\GuestToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

final class EnsureGuestToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie(GuestToken::COOKIE);

        if (! GuestToken::isValid($token)) {
            $token = GuestToken::generate();

            Cookie::queue(
                name: GuestToken::COOKIE,
                value: $token,
                minutes: GuestToken::LIFETIME_MINUTES,
                httpOnly: true,
            );
        }

        $request->attributes->set(GuestToken::ATTRIBUTE, $token);

        return $next($request);
    }
}
