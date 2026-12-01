# Phase 12 — Scored runs, played to the end

**Decided 2026-11-30. This replaces a core rule of the PRD.**

The spec's model is sudden death: one wrong answer ends the run, and the number
that matters is how far you *reached*. Playing it, that is a bad experience —
a player who slips on question 2 of 10 is ejected having seen a fifth of the
quiz, and their only option is to start again.

So runs now play to the end and are **scored**. This is not a tweak; it is a
different game, and it changes the shape of the data rather than a rule in one
place. 24 non-test files and 11 test files reference `reached` or `passed`.

---

## Requirements

- **R12.1 — A run plays to the end.** A wrong answer, a timeout, or leaving the
  tab scores **zero for that question** and moves to the next one. Nothing ends
  a run early except finishing it or abandoning it.

- **R12.2 — Points reward speed.** Each question is worth 20 points
  (configurable). A correct answer earns:

  ```
  points = round(MAX × (BASE + (1 − BASE) × remaining))
  BASE = 0.70        remaining = clamp(1 − elapsed ÷ limit, 0, 1)
  ```

  | When answered (6s timer) | Points |
  | --- | --- |
  | Instantly | 20 |
  | 1s | 19 |
  | 3s (halfway) | 17 |
  | At the buzzer | 14 |
  | Wrong, timed out, or tab left | 0 |

  **Why a 70% floor rather than decaying to zero:** a correct answer with a
  split second left would otherwise score the same as a wrong one, which tells
  the player their knowledge was worth nothing. The floor says "you knew it";
  the remaining 30% says "you knew it *fast*". Speed is the tiebreaker between
  players who both know the material, not the thing being tested.

- **R12.3 — Each answer is scored out loud.** Between questions the player sees
  whether they were right and what it earned — "Correct +18" — rather than
  finding out only at the end.

- **R12.4 — There is no passing.** `passed`, `first_passed_at`, `best_reached`,
  `passes_count` and `reached_sum` are gone, along with pass rate everywhere it
  appeared: the quiz page's public stats, Studio analytics, My plays and the
  sidebar. A player's record on a quiz is their **best score**.

- **R12.5 — Suggestions keep their shape.** R8.4 scored candidates partly on
  pass-rate similarity. With no pass rate, that term becomes **average-score
  similarity**, with the same configured weights and the same neutral value
  (0.5) when either quiz has fewer than 10 counted runs. The formula, the
  config keys and the per-creator cap are unchanged.

- **R12.6 — A creator can copy a quiz's public link** from the Studio, for a
  published quiz only.

---

## What stays exactly as it was

Worth stating, because "no sudden death" sounds like it loosens everything:

- **Strict mode is still server-authoritative.** One question at a time, the
  server's clock decides lateness, the same ~1.5s grace for network latency.
  Removing the death rule does not remove the timing rule — if anything the
  clock matters *more* now, because it sets the points rather than just the
  verdict.
- **Casual mode is still client-checked and re-verified on submit**, and still
  labelled self-reported.
- **Leaving the tab still costs you the question.** It scores zero rather than
  ending the run. That is a smaller penalty than before, but it is still the
  whole question, which is enough to make looking up an answer pointless.
- **Published quizzes are still permanently immutable** (R4.2).
- **The timer is unchanged**: 2–10 seconds per question, chosen by the creator.

---

## Schema

| Table | Removed | Added |
| --- | --- | --- |
| `quizzes` | `passes_count`, `reached_sum` | `score_sum`, `max_score_sum` |
| `quiz_runs` | `reached`, `failure_reason` | `score`, `max_score`, `correct_count` |
| `run_answers` | — | `points` |
| `quiz_user_stats` | `best_reached`, `passed`, `first_passed_at` | `best_score` |

`failure_reason` stays on `run_answers`, where it still records *why* a
question scored zero — wrong answer, timeout, or focus lost. It leaves
`quiz_runs`, where it only ever meant "what ended this run".

`max_score` is stored per run rather than derived, because a quiz's question
count is fixed at publish (R4.2) but a run's score has to stay interpretable on
its own: "78" means nothing without "out of 100".

Two sums on `quizzes` rather than an average, for the same reason `reached_sum`
was a sum: a running total can be incremented inside the same transaction that
finishes a run, and the average is derived on read.

**This drops columns from the live Railway database.** The existing run history
— four plays — loses its `reached` and `passed` values. They have no meaning
under the new model and cannot be converted into a score, because the points a
run would have earned depend on per-answer timings for questions those runs
never reached.

---

## Order of work

The schema and the server have to land together — a migration that drops
`passed` while `QuizAnalytics` still selects it is a broken app — so this is
one change, not four shippable ones.

1. `docs/phase-12.md`, `PLAN.md` — the design. ✅
2. The copy-link button (R12.6). Independent of everything else, so it goes
   first and could ship alone. ✅
3. Migration, models, the scoring calculation. ✅
4. Actions: `AnswerQuestion`, `FinishRun`, `SubmitCasualRun`. ✅
5. Queries: `QuizAnalytics`, `SuggestedQuizzes`, `QuizCardPayload`. ✅
6. Frontend: the play loop, the result screen, My plays, the sidebar, Studio
   stats. ✅
7. The test suite — 13 files, plus the factories and the seeder. ✅

---

## What R8.2 became

"Do not suggest a quiz the viewer has already **passed**" had to mean something
new. It is now "already **aced**" — a best score equal to the maximum.

That needed `max_score` on `quiz_user_stats` as well as `best_score`, so the
anti-join stays a column comparison (`best_score >= max_score`) instead of a
question count per candidate row. It also makes "Best: 78/100" on My plays read
without a second query.

A player who has merely done well still gets the quiz suggested, which is
right: they have something left to beat.

## Verified by

`php artisan test` in CI, on every push: the scoring arithmetic at both ends of
the timer, the clamp, a run played to the end after a wrong answer, and the
stats a finished run writes.

`RunAnswer::$fillable` is the one to watch. `points` was missing from it at
first, so `create()` dropped the column without an error and every answer
stored zero while the run total was right. Mass assignment fails silently; a
test on the stored rows is the only thing that catches it.
