<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class LocaleController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys(Locales::SUPPORTED))],
        ]);

        return back()->withCookie(cookie(
            name: Locales::COOKIE,
            value: $validated['locale'],
            minutes: Locales::COOKIE_MINUTES,
            httpOnly: true,
            sameSite: 'Lax',
        ));
    }
}
