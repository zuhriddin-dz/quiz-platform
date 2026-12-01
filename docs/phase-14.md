# Phase 14 — Three languages

**Decided 2026-12-01.** The app speaks English, Russian and Uzbek.

Not a translation pass bolted onto finished screens: every string a player or
creator can see now comes out of `lang/{locale}/app.php`, on both sides of the
wire. The point of doing it as one phase rather than per page is that the
alternative — half the interface translated and half not — is worse than
English everywhere.

---

## Requirements

- **R14.1 — The interface is available in English, Russian and Uzbek.**
  Uzbek in Latin script, which is the standard in Uzbekistan and what the
  keyboard on most phones there produces. Russian in Cyrillic.

- **R14.2 — The language is chosen, then remembered.** In order: a choice the
  visitor has made, then what their browser asks for, then English. The choice
  lives in a two-year cookie, because it is not a session.

- **R14.3 — The switcher is reachable before signing in.** It sits in the top
  bar, outside the avatar menu. The person who most needs it is the guest who
  cannot read the sign-in button, and that is exactly the person the menu is
  hidden from.

- **R14.4 — Server-produced text is translated too.** The publish blockers, the
  status a creator sees, and every way AI generation can fail are written in
  PHP and rendered in the browser. A half-translated error message is a bug
  report nobody can act on.

- **R14.5 — `/privacy` and `/terms` stay in English.** Deliberately. Three
  versions of a privacy policy are three things that can disagree about what
  the app does with someone's data. English only until a translation can be
  reviewed by someone who would stand behind it.

---

## How a string reaches the screen

```
lang/en|ru|uz/app.php          one file per language, same key tree
  → Locales::messages()        the active language, deep-merged over English
  → HandleInertiaRequests      shared as the `i18n` prop
  → useI18n().t('card.plays')  dotted lookup, :placeholders, plural choice
```

The dictionary is **shared, not fetched**. Every page has text on it in its
first paint; a separate request for the strings would render the app in English
for one frame and then repaint. It is about 4 KB of JSON for one language — the
other two are not something a visitor needs in memory to read the page they are
on.

### Why `messages()` merges over English

`Lang::get('app', [], 'uz')` returns exactly what that file holds. Laravel's
per-key fallback does **not** apply when a whole group is read as an array, so
a key added to `en` and not yet to `uz` would arrive in the browser as
`undefined` and render as the raw key — `studio.publish_title` on a button.
The deep merge makes the fallback behave on the client the way `__()` does on
the server.

### Why not vue-i18n

The whole need is three things: a dotted lookup, `:placeholder` replacement,
and plural selection. All three have to agree **exactly** with what Laravel
does on the server, because R14.4 means the same strings are rendered on both
sides. Two libraries with two sets of plural rules would disagree the first
time a count ended in 2. `useI18n.ts` is 120 lines and mirrors Laravel's
`MessageSelector` on purpose.

---

## The two traps

### Russian has three plural forms

Not two. `1` takes one form, `2–4` a second, `5–20` a third — and it repeats by
tens, so 21 takes the first form again and 25 takes the third. Laravel splits
forms on `|` and expects three for Russian:

```php
'questions' => ':count вопрос|:count вопроса|:count вопросов',
```

Uzbek has **one**: a noun after a number does not inflect ("5 ta savol"), so
those entries hold the same text twice and `pluralIndex()` returns 0 for `uz`
on purpose rather than by accident.

`lang_check.py` enforces the limits — three forms for `ru`, two for the others
— because a fourth form is a sign that somebody tried to encode a rule the
selector cannot reach.

### The locale cookie must not be encrypted

`SetLocale` is **prepended** to the web group, so it runs before anything can
produce user-facing text: validation messages and the generator's failures are
translated deep in the stack. But prepending also puts it ahead of
`EncryptCookies` — and before that middleware runs, `$request->cookie()` hands
back **ciphertext**. The cookie would never match a supported code, and every
request would quietly fall back to English no matter what the visitor picked.

So the cookie is excluded from encryption:

```php
$middleware->encryptCookies(except: [Locales::COOKIE]);
$middleware->web(prepend: [SetLocale::class]);
```

There is nothing in it to protect — a two-letter language code the visitor
chose and can read in their own browser. Leaving it readable is what lets the
locale be known that early. `LocaleTest` has a test for exactly this, named
after the failure, because it is the kind of bug that passes review.

---

## Why the switcher posts

`POST /locale`, not `GET /locale/{code}`.

A GET that changes state is prefetchable, and a crawler following `/locale/ru`
would hand every later visitor whatever language it happened to request last.
It also keeps the choice out of the URL, so a link someone shares carries the
page, not their language. The response is a redirect back, which Inertia
follows as a fresh GET — the new cookie is on the request by then, so the page
that returns is already translated. No reload, no flash of English.

---

## Sentences, not fragments

Three places were rebuilt rather than translated, because they were assembled
from English grammar:

- **`:count question{s} still need{s}…`** in the editor, and the matching
  publish blocker in `CheckPublishable`. English only had to swap a letter and
  a verb; Russian inflects the noun as well, and Uzbek changes neither. Only a
  whole sentence can carry that, so both are `trans_choice` over complete
  forms.

- **"Or `describe it to the AI instead` from a topic or a file"** on the
  new-draft form — a sentence with a link in the middle of it. A translator
  moving the words around cannot be expected to keep three fragments in the
  right order, and in Russian the verb lands somewhere else. The link now wraps
  one whole clause.

- **"▲ 12 `upvotes`"** on the quiz card, where the number was visible and the
  noun was screen-reader-only. "12 upvotes" is "12 голосов", and only one of
  those can be built by concatenation. The number is now inside the translated
  phrase, with the visible version marked `aria-hidden`.

A fourth was a plain bug, found while moving the string: `unreadableFile('')`
produced "That **file file** could not be read as text," because the sprintf
passed the literal word `file` as the extension. It is two keys now.

---

## What this phase did not add

- No language in the URL, and no `hreflang`. The app is one page per quiz, and
  a quiz is written in whatever language its creator wrote it in — the
  interface language says nothing about the content, so there is nothing for a
  search engine to index three ways.
- No translation of **quiz content**. A creator writes the questions; the app
  does not touch them.
- No locale on the user record. The cookie is per device, which is what someone
  switching between a phone and a laptop in a shared office actually wants.

---

## Checked

- `docs/design/lang_check.py` — new. Parses all three files, then checks: the
  same key paths in every language, the same `:placeholders` in every
  translation of a string, the plural-form limit per language, and that every
  key `t('…')` and `__('app.…')` ask for exists in English. 228 keys, 3
  languages, consistent.
- `eslint --no-fix` and `prettier --check` across `resources/` — clean.
- All 21 Vue components compiled with `@vue/compiler-sfc` (script setup and
  template, TypeScript expressions enabled). A full `vite build` cannot run on
  this machine: `node_modules` holds the Linux rolldown binding, and the
  Wayfinder plugin shells out to `php artisan`.
- `docs/design/php_check.py` and `pint_approx.py` — clean.

## Verified by

`tests/Feature/LocaleTest.php` in CI: the resolution order, the primary-subtag
match, the cookie winning over `Accept-Language`, the switcher's allowlist, and
key parity across all three files.

The test named "reads the locale cookie unencrypted" is the important one. It
fails if the cookie is ever taken out of the `encryptCookies` exception list,
which is the change that would quietly serve English to everybody.
