<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** A long-lived cookie identifying a signed-out player, so a guest run has an owner. */
final class GuestToken
{
    public const COOKIE = 'quiz_guest_token';

    /** Where the middleware stashes the resolved token for this request. */
    public const ATTRIBUTE = 'quiz.guest_token';

    /** Two years. "Long-lived" per the spec; survives a browser restart. */
    public const LIFETIME_MINUTES = 60 * 24 * 365 * 2;

    public static function generate(): string
    {
        return (string) Str::ulid();
    }

    public static function isValid(mixed $token): bool
    {
        return is_string($token)
            && preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/', $token) === 1;
    }

    public static function fromRequest(Request $request): ?string
    {
        $token = $request->attributes->get(self::ATTRIBUTE);

        if (self::isValid($token)) {
            return $token;
        }

        $cookie = $request->cookie(self::COOKIE);

        return self::isValid($cookie) ? $cookie : null;
    }
}
