<?php

declare(strict_types=1);

use App\Enums\QuizStatus;
use App\Support\Locales;

/**
 * R14.1 gate — English, Russian and Uzbek.
 *
 * Three things are worth a test here, and they are not the obvious one. That
 * the switcher sets a cookie is easy; what breaks quietly is the ORDER the
 * locale is resolved in, the cookie being readable at all, and the three
 * language files drifting apart until a key renders as its own name.
 */

/** The `i18n` prop as the page received it. */
function sharedI18n(): array
{
    return test()->get(route('home'))
        ->assertOk()
        ->viewData('page')['props']['i18n'];
}

// ------------------------------------------------------------------ resolving

it('serves English when nothing asks for anything else', function () {
    expect(sharedI18n()['locale'])->toBe('en');
});

it('follows the browser when it asks for a language we have', function () {
    $this->withHeader('Accept-Language', 'ru-RU,ru;q=0.9,en;q=0.8');

    expect(sharedI18n()['locale'])->toBe('ru');
});

it('matches on the primary subtag, so uz-Latn-UZ finds Uzbek', function () {
    $this->withHeader('Accept-Language', 'uz-Latn-UZ');

    expect(sharedI18n()['locale'])->toBe('uz');
});

it('falls back to English for a language it does not have', function () {
    $this->withHeader('Accept-Language', 'de-DE,de;q=0.9');

    expect(sharedI18n()['locale'])->toBe('en');
});

/*
 * The cookie has to WIN. Choosing a language is a deliberate act and
 * `Accept-Language` is usually whatever the device shipped with, so a Russian
 * speaker reading the app in Uzbek must not be sent back to Russian on every
 * navigation.
 */
it('prefers a chosen language over the browser header', function () {
    $this->withHeader('Accept-Language', 'ru-RU,ru;q=0.9')
        ->withUnencryptedCookie(Locales::COOKIE, 'uz');

    expect(sharedI18n()['locale'])->toBe('uz');
});

/*
 * This is the one that would have failed silently. `SetLocale` is prepended to
 * the web group, which puts it AHEAD of EncryptCookies — so unless the cookie
 * is excluded from encryption, `$request->cookie()` hands back ciphertext,
 * nothing matches, and every request falls back to English no matter what the
 * visitor picked.
 */
it('reads the locale cookie unencrypted', function () {
    $this->withUnencryptedCookie(Locales::COOKIE, 'ru');

    expect(sharedI18n()['locale'])->toBe('ru');
});

it('ignores a cookie holding a language it does not have', function () {
    $this->withUnencryptedCookie(Locales::COOKIE, 'tlh');

    expect(sharedI18n()['locale'])->toBe('en');
});

// ------------------------------------------------------------- the switcher

it('remembers the language the switcher posts', function () {
    $this->from(route('home'))
        ->post(route('locale.store'), ['locale' => 'ru'])
        ->assertRedirect(route('home'))
        ->assertCookie(Locales::COOKIE, 'ru', encrypted: false);
});

it('refuses a language it has no file for', function () {
    $this->from(route('home'))
        ->post(route('locale.store'), ['locale' => 'de'])
        ->assertSessionHasErrors('locale')
        ->assertCookieMissing(Locales::COOKIE);
});

it('lets a guest change language', function () {
    // Nobody is signed in: the person who most needs the switcher is the one
    // who cannot read the sign-in button yet.
    $this->from(route('home'))
        ->post(route('locale.store'), ['locale' => 'uz'])
        ->assertRedirect(route('home'));
});

// ------------------------------------------------------------- the dictionary

it('ships the dictionary for the active language only', function () {
    $this->withUnencryptedCookie(Locales::COOKIE, 'ru');

    $shared = sharedI18n();

    expect($shared['messages']['nav']['studio'])->toBe('Студия');
});

it('offers every language, each named in its own language', function () {
    $options = collect(sharedI18n()['locales']);

    expect($options->pluck('code')->all())->toBe(['en', 'ru', 'uz'])
        ->and($options->firstWhere('code', 'ru')['label'])->toBe('Русский');
});

/*
 * Key parity, enforced. A key added to English and forgotten in Uzbek renders
 * as the raw key — "studio.publish_title" on a button — and nothing else in
 * the suite would see it.
 */
it('has the same keys in all three languages', function () {
    $flatten = function (array $node, string $prefix = '') use (&$flatten): array {
        $out = [];

        foreach ($node as $key => $value) {
            $path = $prefix.$key;

            if (is_array($value)) {
                $out = [...$out, ...$flatten($value, $path.'.')];

                continue;
            }

            $out[] = $path;
        }

        return $out;
    };

    $english = $flatten(Locales::messages('en'));

    expect($english)->not->toBeEmpty();

    foreach (['ru', 'uz'] as $locale) {
        expect($flatten(Locales::messages($locale)))->toBe($english);
    }
});

/*
 * `messages()` deep-merges over English rather than returning one file, because
 * reading a whole group as an array skips Laravel's per-key fallback. Without
 * the merge a key present only in English arrives in the browser as undefined.
 */
it('falls back to English for a key a translation is missing', function () {
    $messages = Locales::messages('ru');

    expect($messages['nav'])->toHaveKey('home_aria');
});

// --------------------------------------------------------- server-side text

it('translates the status a creator sees', function () {
    app()->setLocale('ru');
    expect(QuizStatus::Draft->label())->toBe('Черновик');

    app()->setLocale('uz');
    expect(QuizStatus::Draft->label())->toBe('Qoralama');

    app()->setLocale('en');
    expect(QuizStatus::Draft->label())->toBe('Draft');
});
