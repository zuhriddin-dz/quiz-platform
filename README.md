# Quiz — a timed vocabulary quiz platform

A web app for making and playing short, timed vocabulary quizzes. A quiz is 5–15 multiple-choice
questions with a 2–10 second timer on each one; answering faster scores more. Anyone can play
without an account. Signing in with Google gets you a Creator Studio, where a quiz can be written
by hand or generated from a topic or an uploaded file.

Live: **https://quiz-app.esignsoft.uz**

The interface is available in English, Russian and Uzbek.

---

## Contents

- [What it does](#what-it-does)
- [Stack](#stack)
- [Running it locally](#running-it-locally)
- [Tests](#tests)
- [How it is put together](#how-it-is-put-together)
- [Design decisions worth knowing](#design-decisions-worth-knowing)
- [Project layout](#project-layout)
- [Configuration](#configuration)
- [Deployment](#deployment)
- [Known limits](#known-limits)

---

## What it does

### Playing

- **No sign-up.** A guest gets a long-lived cookie token, so their attempts and best scores are
  theirs across visits without an account.
- **A run is one sitting.** Three-second countdown, then one question at a time under a timer.
  Four options, chosen with a click or with `W` `A` `S` `D` on a keyboard.
- **Every question is played.** A wrong answer, a timeout, or switching away from the tab scores
  zero for that question and moves on. Nothing ends a run early.
- **Points reward speed.** Each question is worth 20 points. A correct answer earns

  ```
  points = round(20 × (0.70 + 0.30 × fraction of the timer left))
  ```

  so an instant answer scores 20 and one at the buzzer scores 14. There is a floor at 70% because a
  correct answer with a split second left should not score the same as a wrong one.
- **Questions and options are reshuffled every attempt**, so a quiz survives being replayed.
- Correct answers are never shown back, for the same reason.

### Creating

- **Write by hand**, or **describe it and have it drafted.** The composer takes a prompt, an
  optional file (`.txt`, `.md`, `.csv`, `.pdf`), a question count and a timer, and returns a draft
  to review. Nothing is published without an explicit second step.
- **Publishing is one-way for content.** Once published, a quiz's questions, options and timer are
  frozen — players' scores are comparable only if the thing they played is the same thing. To
  change a published quiz, duplicate it as a draft.
- **Listed or unlisted**, chosen at every publish. Unlisted quizzes are reachable by link only.
- **Unpublishing hides a quiz without destroying history.** Past players keep their results.
- **Analytics per quiz**: totals, a per-question breakdown with correct rate and average time, the
  most-picked wrong answer, and a per-player table with guests grouped together.

---

## Stack

| | |
|---|---|
| Backend | PHP 8.4, Laravel 13 |
| Frontend | Vue 3.5 + Inertia 3 (one app, server-driven routing, no separate API) |
| Styling | Tailwind CSS 4, with semantic colour tokens |
| Build | Vite 8, Wayfinder for typed route helpers |
| Database | PostgreSQL 17 |
| Auth | Google OAuth via Socialite — no passwords anywhere |
| Generation | OpenAI Responses API with Structured Outputs |
| Tests | Pest 5, against SQLite in memory |
| Hosting | Railway, from a Dockerfile |

---

## Running it locally

Docker is the only prerequisite.

```bash
docker compose build
docker compose up -d
docker compose exec app php artisan migrate
docker compose exec app npm run dev
```

The container entrypoint creates `.env` from `.env.example`, installs Composer and npm
dependencies if they are missing, and generates `APP_KEY`, so there is nothing to do by hand before
migrating. Leave the last command running — it is the Vite dev server, and it has to run inside the
`app` container where PHP is.

The app is on **http://localhost:8000**.

Three services: `db` (Postgres 17), `app` (PHP-FPM plus Node), `webserver` (nginx). See
[`docker.md`](docker.md) for the full command reference.

### Optional credentials

Everything runs without these; the features they gate are simply absent.

| Variable | What it unlocks |
|---|---|
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Signing in, and therefore the Creator Studio |
| `OPENAI_API_KEY` | The AI composer. With no key the button is not drawn and the endpoint 404s |
| `SUPPORT_EMAIL` | The contact address on the privacy and terms pages |

### A seeded database

```bash
docker compose exec app php artisan db:seed
```

Creates a handful of users with published quizzes, plays and votes, so Explore and the analytics
pages have something in them. It refuses to run in production.

---

## Tests

```bash
docker compose exec app php artisan test
```

Around 300 feature tests, run against SQLite in memory — no Postgres container needed and no
front-end build required (`@vite` is stubbed out in `tests/Pest.php`).

They cover the lifecycle rules, authorization, the run state machine and its bookkeeping, scoring,
rate limits, the suggestion algorithm, analytics, guest-token behaviour, the generator (with the
HTTP client faked, and stray requests forbidden), and locale resolution.

What they deliberately do not cover is anything that needs a browser — the timer, the keyboard
controls, the shuffle, the sounds. [`QA.md`](QA.md) is the manual checklist for those; it is meant
to be walked once before a deploy.

### Static checks

```bash
docker compose exec app vendor/bin/pint --test    # PHP formatting
docker compose exec app npm run format:check      # Prettier
docker compose exec app npm run lint -- --no-fix  # ESLint
python docs/design/lang_check.py                  # language-file parity
```

All four run in CI on every push, alongside the test suite. The last one checks that the three
language files hold the same keys, that each translation keeps the same `:placeholders`, and that
every key the code asks for exists — a key present in English and missing in Uzbek renders as its
own name, and nothing else would catch it.

---

## How it is put together

### One request, one page

Inertia means there is no client-side router and no REST API to keep in step. A controller returns
a page name and its props; Vue renders it. The only JSON endpoints are the two the play loop needs:

```
POST /q/{quiz}/runs      start a run — returns the questions, shuffled, with answer hashes
POST /runs/{run}/submit   submit the whole answer log at the end
```

### The play loop runs offline

Starting a run returns every question at once, each with a SHA-256 hash of
`salt : question_id : correct option text`. The browser resolves a click by hashing what was picked
and comparing — so feedback is instant, with no round trip inside a 2-second timer, and the answers
are never in the page.

The answer log is posted once, at the end. **The server re-checks every answer** against the real
options and recomputes the score from its own timings; the client's numbers are display only. Times
are self-reported, which the analytics page states plainly.

### Where the logic lives

- `app/Actions/` — one class per state change (`PublishQuiz`, `SyncQuestions`, `FinishRun`).
  Controllers validate, authorize and delegate; they hold no business rules.
- `app/Queries/` — the three read models that are too big for a controller: the catalogue, the
  suggestions, the analytics.
- `app/Policies/QuizPolicy.php` — every "may this person do this" decision, in one file. The UI
  renders each action from the same `can` flags the server enforces, so it never offers something
  that would be refused.
- `app/Support/` — small pure helpers: scoring, answer hashing, the guest token, locales.
- `app/Enums/` — the lifecycle (`draft → published ⇄ unpublished`), run status, failure reasons.

### Immutability is enforced at the model

Model events throw `ImmutableQuizException` if a published quiz's content is touched: `saving` and
`deleting` on `Quiz`, `creating` and `updating` on `Question`. It is not a controller check,
because then every new code path would have to remember it.

---

## Design decisions worth knowing

**Scoring constants travel with the run.** `points_per_question` and the 70% floor are read from
config, sent on the start payload, and used by both `app/Support/Scoring.php` and
`resources/js/lib/scoring.ts`. Changing the config changes both sides at once; the numbers are not
written down twice.

**Colour is semantic, never a hue.** `resources/css/app.css` defines roles — `surface`,
`border-subtle`, `text-muted`, `accent`, `timer-high/mid/low` — and components only ever name
roles. A run takes the whole viewport on a `.night` surface that repoints the same roles, which is
why the play components need no dark-mode classes of their own. Contrast was measured against the
surface each element actually renders on.

**Generated content is validated three times.** The model's JSON schema (`strict: true`) guarantees
the *shape* of a response and nothing else — it does not accept length or count constraints, and
the model can still refuse. So the prompt states the rules, and `NormaliseQuestions` enforces them
in PHP, dropping anything that breaks one and telling the creator what it dropped and why.

**The language is a cookie, not a URL segment.** Resolution order is an explicit choice, then
`Accept-Language`, then English. The locale middleware is deliberately prepended to the web group so
validation messages and generator failures are translated too, which is why the locale cookie is
excluded from encryption — read any earlier than that and it would still be ciphertext. See
[`docs/phase-14.md`](docs/phase-14.md).

**Rate limits are per action, not global.** Starting a run is limited (30/min) but answering is
not: a run sends one request at the start and one at the end. Generation is 12/hour per user,
because it is the only action that costs money.

---

## Project layout

```
app/
  Actions/        one class per state change
  Enums/          lifecycle, run status, failure reasons
  Exceptions/     immutability and generation failures
  Http/           controllers, form requests, middleware
  Models/         Eloquent models, with immutability guards
  Policies/       authorization, in one place
  Queries/        catalogue, suggestions, analytics
  Services/Ai/    the generator: request, response, validation
  Support/        scoring, answer hashes, guest token, locales
resources/
  css/app.css     design tokens and semantic roles
  js/
    components/   cards, pills, the play surface, the AI composer
    composables/  the run loop, the timer, the focus guard, i18n, sound
    layouts/      the app shell
    pages/        one file per route
lang/{en,ru,uz}/  every interface string
database/
  migrations/     schema
  factories/      test and seed data
tests/Feature/    the suite
docs/             the requirement documents and per-phase notes
docker/           local images and the production Dockerfile
```

### Requirement numbering

Comments and test sections reference requirement IDs like `R7.4`. These come from
[`PLAN.md`](PLAN.md), which lists every requirement and the files that serve it; `docs/phase-*.md`
cover the decisions behind each phase.

---

## Configuration

Everything app-specific lives in [`config/quiz.php`](config/quiz.php) and
[`config/openai.php`](config/openai.php), read through `config()` rather than `env()` so
`config:cache` cannot blank it in production.

| Setting | Default | Meaning |
|---|---|---|
| `QUIZ_POINTS_PER_QUESTION` | 20 | Points a question is worth at full speed |
| `QUIZ_SCORE_BASE` | 0.70 | Floor for a correct answer at the buzzer |
| `QUIZ_LIMIT_START_RUN` | 30/min | Runs one player may start |
| `QUIZ_LIMIT_GENERATE` | 12/hour | Generations one creator may request |
| `OPENAI_MODEL` | `gpt-6-luna` | Model used for drafting |
| `OPENAI_MAX_SOURCE_CHARACTERS` | 24000 | Upload text is truncated to this |

Publishing limits — 5 to 15 questions, a 2 to 10 second timer — are constants on
`app/Actions/Quiz/CheckPublishable.php`, which is the single source for them: the publish button,
the editor's advisory list and the server-side rejection all read it.

---

## Deployment

Railway builds `docker/app/Dockerfile` and runs `docker/prod/start-container.sh`, which caches
config, routes and views, runs `php artisan migrate --force`, and then serves the app with
FrankenPHP on the Caddyfile in `docker/prod/`. Migrations run at container boot rather than in a
pre-deploy step, because a pre-deploy container does not reliably receive the database variables.

Locally the same Dockerfile has a `dev` stage that runs php-fpm behind nginx instead, so the dev
stack does not depend on the production server at all.

The health check is `GET /up`. [`docs/railway.md`](docs/railway.md) covers the environment
variables, the custom domain and the Google OAuth consent screen.

---

## Known limits

- **No browser tests.** Client-side behaviour — the timer, hotkeys, the shuffle — is covered by the
  manual checklist in `QA.md` and nothing else.
- **Times in analytics are self-reported** by the player's browser. Correctness is not: the server
  re-checks every answer.
- **The privacy policy and terms are English only**, deliberately. A translated legal document that
  nobody has reviewed is worse than one language that is accurate.
- **A quiz cannot be edited after publishing**, by design. There is no "fix a typo" path short of
  duplicating.
- **One locale per device**, not per account — the choice is a cookie, so it does not follow a user
  between their phone and their laptop.
- **No email.** There is nothing to send: no passwords, no verification, no notifications.
