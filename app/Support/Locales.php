<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Lang;

/** The three interface languages, and which one a given request gets. */
final class Locales
{
    public const COOKIE = 'quiz_locale';

    /** Two years, matching the guest token: a language choice is not a session. */
    public const COOKIE_MINUTES = 60 * 24 * 365 * 2;

    /** @var array<string, string> */
    public const SUPPORTED = [
        'en' => 'English',
        'ru' => 'Русский',
        'uz' => "O'zbekcha",
    ];

    public static function isSupported(?string $code): bool
    {
        return $code !== null && array_key_exists($code, self::SUPPORTED);
    }

    public static function resolve(Request $request): string
    {
        $chosen = $request->cookie(self::COOKIE);

        if (self::isSupported($chosen)) {
            return $chosen;
        }

        return self::fromBrowser($request) ?? 'en';
    }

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

    /** @return array<string, mixed> */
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

    /** @return array<int, array{code: string, label: string}> */
    public static function options(): array
    {
        return array_map(
            static fn (string $code, string $label): array => ['code' => $code, 'label' => $label],
            array_keys(self::SUPPORTED),
            array_values(self::SUPPORTED),
        );
    }
}
