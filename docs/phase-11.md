# Phase 11 — AI-assisted drafting

**Added 2026-11-29. This phase is not in the PRD.**

The spec (`quiz-prd-v2.pdf`) describes a hand-authoring Studio and does not mention AI anywhere. This
was asked for after the MVP shipped, and is recorded as its own phase so the line between *what the
spec required* and *what we added* stays visible.

It is additive by construction: no table, no column, no policy and no play rule changed. Generation
is a faster way to **fill** a draft, not a second kind of quiz. Once the creator lands in the editor,
nothing about the quiz records that a model wrote it, and the publish rules (R4.1) judge it exactly as
they judge a typed one. Deleting `app/Services/Ai/`, the controller, the route pair and the Vue page
removes the feature completely.

---

## What was verified, and what was taken on trust

Checked against OpenAI's live docs on 2026-11-29 (`developers.openai.com/api/docs/models` and the
structured-outputs guide):

| Model | Id | Input / output per 1M tokens |
|---|---|---|
| GPT-6.2 Astra | `gpt-6.2-astra` | $8 / $40 |
| GPT-6.2 Sol | `gpt-6.2-sol` | $2 / $10 |
| GPT-6.1 Terra | `gpt-6.1-terra` | $1 / $5 |
| GPT-6 Luna | `gpt-6-luna` | $0.10 / $0.50 |

**`gpt-6-luna` is the default.** Its own model page lists `structured_outputs` under supported
features and both `v1/responses` and `v1/chat/completions` as endpoints. Writing ten four-option
questions from a short source is not a reasoning problem, and at 1/80th of Astra's output price a
creator can regenerate freely.

Taken on trust, and worth re-checking if anything misbehaves:

- Structured Outputs support on **Astra, Sol and Terra individually** was not confirmed from their
  own model pages. The guide's compatibility table is stale — it still lists gpt-4o-era models — so
  it is not evidence either way. Luna is the only one confirmed, which is a second reason it is the
  default.
- The **Chat Completions** body shape was not verified. This app does not use it. If anyone moves to
  that endpoint, `response_format` wraps the schema differently from `text.format` and the code in
  `DraftRequest::body()` will not transfer unchanged.

---

## The three layers, and why there have to be three

`response_format: {type: "json_schema", strict: true}` is often described as making the model's output
safe to use directly. It is not, and the limits are specific.

**What strict mode buys:** a reply that parses as JSON, with exactly the declared keys and types, or
an explicit refusal.

**What it cannot buy:** strict mode *rejects* `maxLength`, `minLength`, `minItems`, `maxItems`,
`minimum` and `maximum`. So none of the rules that actually matter for a quiz question can be written
into the schema:

- exactly four options
- all four distinct after trimming and case-folding
- a prompt at most 200 characters
- an option at most 80 characters

`enum` *is* kept, which is why `correct_option_index` is declared as `enum: [0,1,2,3]` rather than as
an integer with a range. That one field is the only question-level rule the model genuinely cannot
break.

Everything else is handled in three places, and they are deliberately complementary:

1. **`DraftRequest::schema()`** — shape, and the one enum.
2. **`DraftRequest::systemPrompt()`** — every rule the schema cannot express, stated as a hard
   requirement, plus the reasons that come from how the game plays (a player has 2–10 seconds, so a
   prompt that takes eight seconds to read is a broken question however correct it is).
3. **`NormaliseQuestions`** — the same rules again, checked in PHP against what arrived.

Layer 3 is not belt-and-braces. It is the only one of the three that is ours.

### Why failures are dropped rather than stored

A question with two identical options would store fine, count toward the draft, and then block the
publish button with a message the creator cannot act on without hunting for the offending row.
Dropping it costs them one replacement. Keeping it costs them a search. The reason is reported in the
flash message, so nothing is dropped silently:

> 5 questions drafted. Review them before publishing. 3 questions were dropped (repeated options; the
> wrong number of options; a question over 200 characters). Add replacements in the editor.

`repeated options` is the one the models hit most often, and usually through capitalisation — two
options differing only in case look fine in the reply and make the question unanswerable in play.

---

## Decisions

**A draft, always (R11.2).** `GenerateDraft` has no path to publishing and must not grow one. The
questions have not been read by a human, and R4.2 makes publishing permanent — a generated quiz that
auto-published would be an unfixable artefact with someone's name on it.

**`SyncQuestions` writes the rows, not this action.** Generated questions land through exactly the
same code as typed ones: same position numbering, same four-slot padding, same handling of a missing
correct answer. One writer, so there is nothing for the two paths to disagree about.

**Mode and timer are chosen by the creator, not the model.** Both are play mechanics rather than
content. The model has no way to know whether this quiz should be server-refereed, or whether six
seconds suits the audience. Only title, description and questions are generated.

**`Http` facade, not an SDK.** The request is one POST with a hand-written schema; an SDK would add a
dependency to save about ten lines. `Http::fake()` then makes the whole feature testable with no key
and no network.

**No retries.** A retry on a model call doubles the bill for the same answer, and the creator is
sitting in front of a button they can press again. The only case a retry would genuinely help — a 429
from the provider — is exactly where retrying immediately is wrong.

**Rate-limited per hour, not per minute (R11.4).** Every other limiter in the app protects the
database from a loop. This one protects the bill, and a per-minute window does not bound a bill
usefully: 30/min is 43,000/day. An hour also matches the behaviour — a creator who has generated
twelve drafts in an hour has not been reviewing them.

**Absent, not disabled (R11.5).** With no key, the Studio draws no entry point and both routes 404.
A server without a key should not be a server with a broken button.

**An uploaded file is data, never instructions.** The source text is fenced between markers and the
model is told, in the same breath, that instructions inside it are part of the document and must be
ignored. A creator can upload anything, including a file written to subvert the prompt.

**Nothing is stored.** The upload is read, reduced to text, truncated, used for one request and
dropped; `storage/` never sees it. A creator's source material may be someone else's copyrighted
textbook, and this app has no business keeping a copy.

**The provider's error text never reaches the creator (R11.6).** An error body can echo the request,
and the request holds the source material — and in at least one real OpenAI message, the API key.
`QuizGenerationException` picks its wording from the status code alone; the provider's `type` and
`code` go to the log. The log never gets request or reply bodies either, only status codes and token
counts.

**The extension picks the reader; it does not prove the type.** `SourceText` rejects anything with a
NUL byte in its first 8 KB, so a JPEG renamed `notes.txt` fails on its bytes rather than its name. A
MIME rule was considered and rejected: `.md` arrives as `text/plain` or `text/markdown` depending on
the browser, and `.csv` frequently as `application/vnd.ms-excel`, so a MIME allowlist would reject
files this app reads perfectly well.

---

## PDF support is optional at runtime

`smalot/pdfparser` is in `composer.json`, but `SourceText::supportsPdf()` is a `class_exists()` check
rather than an assumption. Two reasons:

- The app boots and the full suite passes on a checkout where `composer install` has not been re-run.
- A server without it degrades to "PDF reading is not installed, paste the text instead" rather than
  to a 500.

The file picker's `accept` list and the form's helper text are both built from that check, so the UI
can never offer something the extractor would refuse.

An encrypted PDF, a malformed one and a scan with no text layer all look identical from here and all
have the same answer for the creator, so they share one message.

---

## Cost ceilings

`OPENAI_MAX_SOURCE_CHARACTERS` (default 24,000 ≈ 6k tokens, about $0.0006 of input on Luna) is
applied **before the request is built**, so a 300-page PDF cannot quietly become a large bill.
`SourceText::truncate()` cuts at the last paragraph or sentence boundary in the final fifth of the
budget, so the model is not handed half a sentence — but a source with no punctuation is still cut at
the limit rather than back to almost nothing.

`question_count` caps what is **kept**, not just what is asked for. A model that returns fifteen when
ten were requested has not given the creator a bonus; it has given them five rows to delete.

Try `OPENAI_REASONING_EFFORT=medium` before paying for a bigger model. It is by far the cheapest
quality dial.

---

## Likely first-run fixes

Written without a PHP runtime on this machine, so these are the parts to watch on the first real run:

1. **`extensions:` validation rule.** Laravel 10.14+, so fine on 13 — but it checks the *extension*,
   and `UploadedFile::fake()->create('slides.pptx')` in the tests relies on that. If it behaves
   unexpectedly, the fallback is a closure rule reading `getClientOriginalExtension()`.
2. **`Http::preventStrayRequests()` in `beforeEach`.** If any existing test in the suite makes an
   outbound HTTP call, this file's `beforeEach` does not affect it (it is scoped to this file), but
   confirm the Google auth tests still pass.
3. **The reasoning item in the fake reply.** `aiReply()` puts a `reasoning` item *before* the message
   on purpose: that is what a reasoning model returns, and it is exactly what breaks a parser reading
   `output[0]`. `QuizGenerator::decode()` walks the list for this reason.
4. **`range(0, Question::OPTION_COUNT - 1)`** produces `[0,1,2,3]` as a PHP list, which `json_encode`
   emits as a JSON array. If `OPTION_COUNT` ever changes, the enum follows automatically.
5. **`final readonly class GeneratedDraft`** needs PHP 8.2+. The project requires 8.4.
6. **Timeout.** 90s default. If generations time out, the first thing to check is whether
   `reasoning.effort` is higher than `low` in that environment, not the timeout itself.

---

## Commands

`composer.json` now requires `smalot/pdfparser`, so **`composer.lock` must be regenerated and
committed** before the next Railway deploy — the prod build runs `composer install --no-dev`, which
fails outright on a lock file that does not match `composer.json`:

```powershell
docker compose exec app composer update smalot/pdfparser --with-all-dependencies
```

```powershell
docker compose exec app php artisan test --filter=QuizGeneration
```

```powershell
docker compose exec app php artisan test
```

The key is a secret and belongs in the environment only — never in a committed `.env`:

```powershell
docker compose exec app php artisan config:clear
```
