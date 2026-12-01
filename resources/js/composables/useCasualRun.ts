import { useCasualChecker } from '@/composables/useCasualChecker';
import { useFocusGuard } from '@/composables/useFocusGuard';
import { useI18n } from '@/composables/useI18n';
import { useRunTimer } from '@/composables/useRunTimer';
import { pointsFor } from '@/lib/scoring';
import type { AnswerOutcome, CasualAnswerEntry, CasualVerdict, PlayPhase, ShuffledQuestion, StartedCasualRun } from '@/types/play';
import { computed, ref } from 'vue';

const COUNTDOWN_FROM = 3;

const FEEDBACK_MS = 1100;

/**
 * The play loop.
 *
 *   idle -> countdown -> question -> feedback -> question -> ... -> finished
 *
 * Every question is played and scored; nothing ends a run early. The answer
 * log is posted once, at the end, and the server re-checks it.
 */
export function useCasualRun(quizUlid: string) {
    const { t } = useI18n();

    const phase = ref<PlayPhase>('idle');
    const countdown = ref(COUNTDOWN_FROM);

    const runId = ref<string | null>(null);
    const questions = ref<ShuffledQuestion[]>([]);
    const index = ref(0);
    const secondsPerQuestion = ref(0);
    const pointsPerQuestion = ref(0);
    const baseFraction = ref(0);
    const score = ref(0);
    const maxScore = ref(0);

    /** R12.3 — what the last answer earned, shown during `feedback`. */
    const outcome = ref<AnswerOutcome | null>(null);

    let feedbackTimer: ReturnType<typeof setTimeout> | null = null;

    const clearFeedback = (): void => {
        if (feedbackTimer !== null) {
            clearTimeout(feedbackTimer);
            feedbackTimer = null;
        }
    };

    const result = ref<CasualVerdict | null>(null);
    const error = ref<string | null>(null);
    const wrongIndex = ref<number | null>(null);

    const log: CasualAnswerEntry[] = [];
    let answeredThisQuestion = false;
    let shownAt = 0;

    const { prepare } = useCasualChecker();

    const timer = useRunTimer(() => answer(null, 'timeout'));

    // R5.7 — same rule as strict: fatal only on a live question.
    useFocusGuard(
        () => phase.value === 'question' && timer.running.value,
        () => answer(null, 'focus_lost'),
    );

    const question = computed<ShuffledQuestion | null>(() => questions.value[index.value] ?? null);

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

    const showQuestion = (): void => {
        answeredThisQuestion = false;
        wrongIndex.value = null;
        phase.value = 'question';
        shownAt = performance.now();
        timer.start(secondsPerQuestion.value);
    };

    const finish = async (): Promise<void> => {
        timer.stop();

        try {
            const verdict = await post<CasualVerdict>(`/runs/${runId.value}/submit`, {
                answers: log,
            });

            score.value = verdict.score;
            maxScore.value = verdict.max_score;
            result.value = verdict;
            phase.value = 'finished';
        } catch {
            phase.value = 'idle';
            error.value = t('play.submit_failed');
        }
    };

    const answer = (displayedIndex: number | null, reason?: 'timeout' | 'focus_lost'): void => {
        if (answeredThisQuestion || phase.value !== 'question') {
            return;
        }

        const current = question.value;

        if (!current) return;

        answeredThisQuestion = true;
        timer.pause();

        const timeMs = Math.round(performance.now() - shownAt);

        const chosen = reason ? null : (displayedIndex as number);

        // Instant: a precomputed boolean, no await (R6.2).
        const isCorrect = chosen !== null && current.correctness[chosen];

        const points = pointsFor(isCorrect, timeMs / 1000, secondsPerQuestion.value, pointsPerQuestion.value, baseFraction.value);

        if (reason) {
            log.push({ question_id: current.id, reason, time_ms: timeMs });
        } else {
            log.push({
                question_id: current.id,
                // The ORIGINAL index, mapped back from the client's own shuffle.
                chosen_option_index: current.originalIndexes[chosen as number],
                time_ms: timeMs,
            });
        }

        if (!isCorrect && chosen !== null) {
            wrongIndex.value = chosen;
        }

        score.value += points;

        outcome.value = {
            correct: isCorrect,
            points,
            failure_reason: reason ?? (isCorrect ? null : 'wrong_answer'),
            chosen_displayed_index: chosen,
        };

        // R12.1 — every question is played, whatever happened to this one.
        if (index.value >= questions.value.length - 1) {
            phase.value = 'feedback';

            clearFeedback();
            feedbackTimer = setTimeout(() => {
                feedbackTimer = null;
                void finish();
            }, FEEDBACK_MS);

            return;
        }

        phase.value = 'feedback';

        clearFeedback();
        feedbackTimer = setTimeout(() => {
            feedbackTimer = null;

            if (phase.value !== 'feedback') {
                return;
            }

            outcome.value = null;
            wrongIndex.value = null;
            index.value += 1;
            showQuestion();
        }, FEEDBACK_MS);
    };

    const start = async (): Promise<void> => {
        if (['countdown', 'question', 'feedback'].includes(phase.value)) {
            return;
        }

        error.value = null;
        result.value = null;
        outcome.value = null;
        score.value = 0;
        maxScore.value = 0;
        clearFeedback();
        index.value = 0;
        log.length = 0;

        try {
            const started = await post<StartedCasualRun>(`/q/${quizUlid}/runs`, {});

            runId.value = started.run.id;
            secondsPerQuestion.value = started.run.seconds_per_question;
            pointsPerQuestion.value = started.run.points_per_question;
            baseFraction.value = started.run.base_fraction;
            maxScore.value = started.run.max_score;

            const [prepared] = await Promise.all([prepare(started.questions, started.run.salt), runCountdown()]);

            questions.value = prepared;

            showQuestion();
        } catch {
            phase.value = 'idle';
            error.value = t('play.start_failed');
        }
    };

    const choose = (displayedIndex: number): void => answer(displayedIndex);

    const isPlaying = computed(() => phase.value === 'question' || phase.value === 'feedback');

    const questionCount = computed(() => questions.value.length);

    const questionNumber = computed(() => index.value + 1);

    return {
        phase,
        countdown,
        question,
        questionCount,
        questionNumber,
        secondsPerQuestion,
        score,
        maxScore,
        outcome,
        result,
        error,
        wrongIndex,
        isPlaying,
        timer,
        start,
        choose,
    };
}
