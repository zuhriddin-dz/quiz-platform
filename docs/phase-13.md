# Phase 13 — One play mode

**Decided 2026-11-30.** There is one way to play a quiz, and players are never asked to choose it.

The spec had two modes. **Strict** kept the clock on the server: every question was issued and
answered in its own request, so the time that counted was measured between two server timestamps.
**Casual** sent the whole quiz at once and let the browser run the timer, reporting the result at
the end.

---

## Why one, and why that one

Strict existed to make times trustworthy. It does not, quite: the round trip is inside the window
being measured, so a player on a slow connection is charged for their latency. It also puts a
network request inside a 2-second timer, which is the worst possible place for one.

Casual's weakness is the opposite and smaller: the browser reports its own times, so they can be
faked. But **correctness is still re-checked on the server** — the client never receives an answer,
only a SHA-256 of `salt : question_id : correct option text` — and the server recomputes the score
from the submitted log. What a cheat can forge is a fast time, on a vocabulary quiz, for a score
nobody is paid for.

Set against that, casual is instant: a click resolves on the same frame, with no spinner inside the
clock. For a game whose whole feel is speed, that is the mode worth keeping.

So: one mode, casual's mechanics, and the word "casual" never shown to anyone. A choice a player
cannot get wrong should not be a choice.

---

## What came out

Columns on `quiz_runs`, dropped in `2026_11_30_000200_one_play_mode.php`:

| Column | Why it existed |
|---|---|
| `mode` | which of the two the run was |
| `option_orders` | the server's record of the shuffle, so it could grade a displayed index |
| `current_index` | which question the server had issued |
| `current_issued_at` | when it issued it, for the server-side timing |

The last three were strict's whole state machine. Casual needs none of it: the shuffle happens in
the browser, and the submitted log reports original indexes.

Code deleted outright: `QuizMode`, `StartRun`, `AnswerQuestion`, `AnswerRunRequest`,
`QuestionPayload`, `useStrictRun.ts`, `ModeBadge.vue`, and the strict test files.

`POST /runs/{run}/answer` is gone with them. The play loop is two endpoints now — start, and
submit at the end.

---

## The name that stayed

`useCasualRun`, `StartCasualRun`, `SubmitCasualRun`, `CasualVerdict`. "Casual" is the old mode
name for what is now the only mode, which is a wart: it names a distinction that no longer exists.

Renaming it touches about fifteen files across PHP, TypeScript and the suite, for no behaviour
change, so it has not been done. It is worth doing as its own change, with the tests green before
and after.

---

## Verified by

The suite, with the strict tests removed rather than rewritten: `CasualRunTest` and
`RunBookkeepingTest` cover the one remaining path end to end — start, answer, time out, lose focus,
submit, and the stats a finished run writes.

One of those tests is "stores no option permutation for a casual run", which is the check that the
shuffle really did move to the client and that nothing is still writing the column the migration
dropped.
