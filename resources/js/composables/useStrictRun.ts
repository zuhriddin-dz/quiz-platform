import { useFocusGuard } from '@/composables/useFocusGuard';
import { useRunTimer } from '@/composables/useRunTimer';
import type { AnswerOutcome, AnswerVerdict, FinishedVerdict, PlayPhase, PlayQuestion, StartedRun } from '@/types/play';
import { computed, ref } from 'vue';

/**
 * The strict-mode state machine, in one place.
 *
 *   idle -> countdown -> question -> checking -> feedback -> question
 *                                                            -> ... -> finished
 *
 * Every transition is here rather than in the component, because the rules
 * that make strict mode fair are transitions: the timer pauses on `checking`,
 * focus only costs the question during `question`, and exactly one answer may
 * be sent per question.
 *
 * R12.1 removed the branch that ended a run on a wrong answer. `feedback` is
 * what replaced it: sudden death never needed the phase, because there was
 * nothing after a wrong answer to return to.
 */
const COUNTDOWN_FROM = 3;

/**
 * How long "Correct +18" is held before the next question.
 *
 * Short on purpose. A question lasts 2-10 seconds, so a feedback pause that
 * reads as generous in isolation is an interruption here; this is long enough
 * to read two words and a number, and no longer.
 */
const FEEDBACK_MS = 1100;

export function useStrictRun(quizUlid: string) {
    const phase = ref<PlayPhase>('idle');
    const countdown = ref(COUNTDOWN_FROM);

    const runId = ref<string | null>(null);
    const question = ref<PlayQuestion | null>(null);
    const questionCount = ref(0);
    const secondsPerQuestion = ref(0);
    const score = ref(0);
    const maxScore = ref(0);

    /** R12.3 — what the last answer earned, shown during `feedback`. */
    const outcome = ref<AnswerOutcome | null>(null);

    const result = ref<FinishedVerdict | null>(null);
    const error = ref<string | null>(null);

    /** Cleared on every transition out of feedback, so a fast exit cannot
     *  leave a timer that shows the next question on a finished run. */
    let feedbackTimer: ReturnType<typeof setTimeout> | null = null;

    const clearFeedback = (): void => {
        if (feedbackTimer !== null) {
            clearTimeout(feedbackTimer);
            feedbackTimer = null;
        }
    };

    /**
     * One answer per question, enforced here rather than by disabling buttons:
     * a click, a keypress, the timer and the focus guard can all fire within
     * the same frame.
     */
    let answerSent = false;

    const timer = useRunTimer(() => {
        void submit({ reason: 'timeout' });
    });

    // R5.7 — only costs the question while one is showing and its timer runs.
    useFocusGuard(
        () => phase.value === 'question' && timer.running.value,
        () => void submit({ reason: 'focus_lost' }),
    );

    const csrf = (): string => document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

    const post = async <T>(url: string, body: unknown): Promise<T> => {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            body: JSON.stringify(body ?? {}),
        });

        if (!response.ok) {
            throw new Error(`Request failed with ${response.status}`);
        }

        return (await response.json()) as T;
    };

    /** The 3-2-1 before the first question (R5.6 shared rules). */
    const runCountdown = (): Promise<void> =>
        new Promise((resolve) => {
            phase.value = 'countdown';
            countdown.value = COUNTDOWN_FROM;

            const step = (): void => {
                if (countdown.value <= 1) {
                    resolve();

                    return;
                }

                countdown.value -= 1;
                window.setTimeout(step, 1000);
            };

            window.setTimeout(step, 1000);
        });

    const showQuestion = (next: PlayQuestion): void => {
        question.value = next;
        answerSent = false;
        phase.value = 'question';
        timer.start(secondsPerQuestion.value);
    };

    const start = async (): Promise<void> => {
        if (['countdown', 'question', 'checking', 'feedback'].includes(phase.value)) {
            return;
        }

        error.value = null;
        result.value = null;
        outcome.value = null;
        score.value = 0;
        maxScore.value = 0;
        clearFeedback();

        try {
            // Started BEFORE the countdown, so the first question is already
            // in hand when it reaches zero and there is no stall. The server
            // issues its clock on the question it hands back, and the client
            // timer only starts when the question is actually shown.
            const started = await post<StartedRun>(`/q/${quizUlid}/runs`, {});

            runId.value = started.run.id;
            questionCount.value = started.run.question_count;
            secondsPerQuestion.value = started.run.seconds_per_question;
            // Known before the first answer, so the score reads "0 / 100"
            // during question one rather than "0 / 0".
            maxScore.value = started.run.max_score;

            await runCountdown();

            showQuestion(started.question);
        } catch {
            phase.value = 'idle';
            error.value = 'Could not start the run. Please try again.';
        }
    };

    const submit = async (body: { displayed_index: number } | { reason: 'timeout' | 'focus_lost' }): Promise<void> => {
        if (answerSent || runId.value === null) {
            return;
        }

        if (phase.value !== 'question') {
            return;
        }

        answerSent = true;

        // R5.8 — pause the display timer for the round trip and say so.
        timer.pause();
        phase.value = 'checking';

        try {
            const verdict = await post<AnswerVerdict>(`/runs/${runId.value}/answers`, body);

            score.value = verdict.score;
            maxScore.value = verdict.max_score;

            timer.stop();

            // R12.3 — show what this answer earned before moving on, whether
            // it was right or wrong. The server never sends the correct
            // option (R5.4), so there is nothing here to reveal.
            outcome.value = {
                correct: verdict.correct,
                points: verdict.points,
                failure_reason: verdict.failure_reason,
                chosen_displayed_index: verdict.chosen_displayed_index,
            };

            if (verdict.verdict === 'finished') {
                result.value = verdict;
                phase.value = 'finished';

                return;
            }

            phase.value = 'feedback';

            const next = verdict.question;

            clearFeedback();
            feedbackTimer = setTimeout(() => {
                feedbackTimer = null;

                // The player may have left the run while this was pending.
                if (phase.value !== 'feedback') {
                    return;
                }

                outcome.value = null;
                showQuestion(next);
            }, FEEDBACK_MS);
        } catch {
            // The answer may or may not have landed. Re-asking would risk
            // answering the NEXT question by accident, so stop and say so.
            timer.stop();
            phase.value = 'idle';
            error.value = 'Lost connection mid-answer. Start again to be sure.';
        }
    };

    const choose = (displayedIndex: number): void => {
        void submit({ displayed_index: displayedIndex });
    };

    const isPlaying = computed(() => ['question', 'checking', 'feedback'].includes(phase.value));

    return {
        phase,
        countdown,
        question,
        questionCount,
        secondsPerQuestion,
        score,
        maxScore,
        outcome,
        result,
        error,
        isPlaying,
        timer,
        start,
        choose,
        clearFeedback,
    };
}
