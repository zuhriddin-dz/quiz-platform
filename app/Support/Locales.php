<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;

/**
 * R14.1 — the three languages the app speaks.
 *
 * Uzbek is written in Latin script, which is the standard in Uzbekistan and
 * what the keyboard on most phones there produces. Russian is Cyrillic.
 *
 * The codes are the ISO 639-1 ones, so they go straight into `<html lang>`
 * where browsers and screen readers use them to pick hyphenation and
 * pronunciation.
 */
final class Locales
{
    public const COOKIE = 'quiz_locale';

    /** Two years, matching the guest token: a language choice is not a session. */
    public const COOKIE_MINUTES = 60 * 24 * 365 * 2;

    /**
     * Code => the language's name IN that language.
     *
     * Never "Uzbek" in an English list: someone who cannot read the current
     * language has to be able to find their own, and the only word guaranteed
     * to help them is the one they already know.
     *
     * @var array<string, string>
     */
    public const SUPPORTED = [
        'en' => 'English',
        'ru' => 'Русский',
        'uz' => "O'zbekcha",
    ];

    public static function isSupported(?string $code): bool
    {
        return $code !== null && array_key_exists($code, self::SUPPORTED);
    }

    /**
     * What language to serve this request in.
     *
     * In order: an explicit choice the visitor has already made, then what
     * their browser asks for, then English. The cookie wins over the browser
     * because choosing is a deliberate act and `Accept-Language` is usually
     * whatever the device shipped with.
     */
    public static function resolve(Request $request): string
    {
        $chosen = $request->cookie(self::COOKIE);

        if (self::isSupported($chosen)) {
            return $chosen;
        }

        return self::fromBrowser($request) ?? 'en';
    }

    /**
     * The best supported match for the browser's `Accept-Language`.
     *
     * Matched on the PRIMARY subtag, so `ru-RU`, `ru-UA` and plain `ru` all
     * find Russian. `uz-Latn-UZ` likewise.
     */
    private static function fromBrowser(Request $request): ?string
    {
        foreach ($request->getLanguages() as $language) {
            $primary = strtolower(explode('_', str_replace('-', '_', $language))[0]);

            if (self::isSupported($primary)) {
                return $primary;
            }
        }

        return null;
    }

    /**
     * Every interface string for one locale, as one nested array.
     *
     * Deep-merged over English rather than returned on its own, because
     * Laravel's per-key fallback does NOT apply when a whole group is read as
     * an array: `Lang::get('app', [], 'uz')` returns exactly what that file
     * holds, so a key added to `en` and not yet to `uz` would arrive in the
     * browser as `undefined` and render as the raw key. Merging makes the
     * fallback work the same way on the client as `__()` does on the server.
     *
     * @return array<string, mixed>
     */
    public static function messages(?string $locale = null): array
    {
        $locale ??= app()->getLocale();

        $english = self::group('en');

        if ($locale === 'en') {
            return $english;
        }

        return array_replace_recursive($english, self::group($locale));
    }

    /** @return array<string, mixed> */
    private static function group(string $locale): array
    {
        $messages = Lang::get('app', [], $locale);

        return is_array($messages) ? $messages : [];
    }

    /**
     * The switcher's options, in a fixed order.
     *
     * @return array<int, array{code: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (string $code, string $label): array => ['code' => $code, 'label' => $label],
            array_keys(self::SUPPORTED),
            array_values(self::SUPPORTED),
        );
    }
}
