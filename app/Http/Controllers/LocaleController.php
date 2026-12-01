<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * R14.1 — remember which of the three languages someone wants.
 *
 * POST rather than GET, for two reasons. A GET that changes state is
 * prefetchable, and a crawler following `/locale/ru` would hand every later
 * visitor whatever language it happened to request last. It also keeps the
 * choice out of the URL, so a link someone shares carries the page, not their
 * language.
 *
 * The answer is a redirect back, which Inertia follows as a fresh GET — the
 * new cookie is on the request by then, so the page that returns is already
 * translated. No reload, no flash of English.
 */
final class LocaleController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            // Allowlisted against the three we have files for. Anything else
            // would set a cookie that `Locales::resolve()` then ignores on
            // every later request, which looks like the switcher is broken.
            'locale' => ['required', 'string', Rule::in(array_keys(Locales::SUPPORTED))],
        ]);

        return back()->withCookie(cookie(
            name: Locales::COOKIE,
            value: $validated['locale'],
            minutes: Locales::COOKIE_MINUTES,
            // Not readable from JavaScript: nothing on the client needs to
            // read it, because the active locale arrives as an Inertia prop.
            httpOnly: true,
            sameSite: 'Lax',
        ));
    }
}
