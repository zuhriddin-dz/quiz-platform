<script setup lang="ts">
/**
 * GET /q/{ulid} — the quiz page, and the host of the play loop.
 *
 * Also the share link for unlisted quizzes, so nothing here assumes the
 * visitor arrived from Explore.
 *
 * DESIGN: the page is paper — calm, readable, the title in serif. The moment a
 * run starts it is replaced by a full-viewport `.night` surface. That is not
 * decoration: a run is 2-10 seconds per question under sudden death, and the
 * top bar, sidebar and suggestions are all things you could lose a run by
 * clicking. Taking the viewport removes them and leaves four options lit on a
 * dark field.
 *
 * `.night` repoints the semantic colour tokens (resources/css/app.css), so
 * OptionGrid, Countdown and RunResult need no dark-surface classes of their own.
 */
import Countdown from '@/components/play/Countdown.vue';
import OptionGrid from '@/components/play/OptionGrid.vue';
import RunResult from '@/components/play/RunResult.vue';
import QuizCard from '@/components/QuizCard.vue';
import SoundToggle from '@/components/SoundToggle.vue';
import { useCasualRun } from '@/composables/useCasualRun';
import { useI18n } from '@/composables/useI18n';
import { usePointerLayout } from '@/composables/usePointerLayout';
import { useSound } from '@/composables/useSound';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

defineOptions({ layout: AppLayout });

type FullQuiz = {
    ulid: string;
    title: string;
    description: string | null;
    creator: { name: string; avatar_url: string | null };
    seconds_per_question: number;
    question_count: number;
    is_playable: boolean;
    upvotes_count: number;
    runs_count: number;
    status: string;
    is_creator: boolean;
};

const props = defineProps<{
    unavailable: boolean;
    quiz: FullQuiz | { title: string };
    stats?: {
        has_enough_runs: boolean;
        minimum_runs: number;
        average_score: number | null;
        average_score_fraction: number | null;
        max_score: number;
        runs_count: number;
    };
    your_stats?: {
        attempts: number;
        best_score: number;
    } | null;
    can_vote?: boolean;
    has_voted?: boolean;
    suggestions?: {
        ulid: string;
        title: string;
        creator: { name: string; avatar_url: string | null };
        question_count: number;
        seconds_per_question: number;
        upvotes_count: number;
        runs_count: number;
    }[];
}>();

const quiz = computed(() => props.quiz as FullQuiz);

/* The run composable branches on `unavailable`, which is constant for the
 * page's lifetime, so instantiating conditionally is safe.
 *
 * R13.1 — there is one engine. This block used to hold a pair of every value
 * below, picking between `strict!` and `casual!` on the quiz's mode. */
const { hasKeyboardLayout } = usePointerLayout();
const { t } = useI18n();

const run = props.unavailable ? null : useCasualRun(quiz.value.ulid);

const phase = computed(() => (props.unavailable ? 'idle' : run!.phase.value));
const countdown = computed(() => run!.countdown.value);
const error = computed(() => run!.error.value);
const result = computed(() => run!.result.value);
const isPlaying = computed(() => run!.isPlaying.value);
const timer = computed(() => run!.timer);

const prompt = computed(() => run!.question.value?.prompt ?? '');
const options = computed<string[]>(() => run!.question.value?.options ?? []);
const questionNumber = computed(() => run!.questionNumber.value);
const questionCount = computed(() => run!.questionCount.value);

/**
 * R12.3 — the option the player just picked wrongly, marked during `feedback`.
 *
 * A wrong answer is no longer the end of the run, so the mark comes from the
 * per-answer outcome and has to clear before the next question.
 */
const wrongIndex = computed<number | null>(() => run!.wrongIndex.value);

/** What the last answer earned, for the between-questions line. */
const outcome = computed(() => run!.outcome.value);

const score = computed(() => run!.score.value);

const start = (): void => void run!.start();
const choose = (index: number): void => run!.choose(index);

/**
 * Leave the play surface and return to the quiz page. `phase` is a plain ref
 * on the composable, so the page can put the machine back to rest; the run
 * itself is already finished server-side by this point.
 */
const exitRun = (): void => {
    run!.phase.value = 'idle';
};

const showOptions = computed(() => options.value.length > 0 && ['question', 'checking', 'feedback'].includes(phase.value));

/** R6.2 — casual has no checking state, so this is always false there. */
const isChecking = computed(() => phase.value === 'checking');

/** The run has taken the viewport. */
const inRun = computed(() => !props.unavailable && phase.value !== 'idle');

/* ------------------------------------------------------------------- sound
 * R10.2 — two slots, driven off the ANSWER, so there is exactly one place
 * that decides what is audible.
 */
const sound = useSound();

/*
 * One sound per question: `win` when the answer was right, `fail` when it was
 * not. It is the answer the player is waiting on, so that is the moment the
 * sound belongs to — a single sting at the end of a run cannot tell you which
 * question you lost.
 *
 * A timeout and a tab left both play `fail` as well. They score the same zero
 * as a wrong pick, and a question that goes silent is read as the app having
 * missed the input rather than as having lost the point.
 *
 * There is no sound at the finish any more. The last answer's sting plays
 * about a second before the result screen appears, and two in a row read as
 * one noise that stuttered. There is still no background bed: it would
 * compete with the player's own reading of the question.
 *
 * The watcher is on `outcome` rather than on `phase`, because `outcome` is a
 * fresh object per answer — so two identical verdicts in a row are two
 * events, which is what the player just did.
 */
watch(outcome, (now) => {
    if (props.unavailable || now === null) return;

    if (now.correct) {
        sound.playWin();
    } else {
        sound.playFail();
    }
});

/* ------------------------------------------------------------------ voting */
const voting = ref(false);

const toggleVote = (): void => {
    if (voting.value) return;

    voting.value = true;

    router.post(
        `/q/${quiz.value.ulid}/vote`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                voting.value = false;
            },
        },
    );
};

/** R7.4 + R12.4 — whole percents; there is no difficulty label. */
const averageScorePercent = computed(() =>
    props.stats?.average_score_fraction === null || props.stats?.average_score_fraction === undefined
        ? null
        : Math.round(props.stats.average_score_fraction * 100),
);

const averageScore = computed(() =>
    props.stats?.average_score === null || props.stats?.average_score === undefined ? null : Math.round(props.stats.average_score),
);

/*
 * The status word inside "it is a draft", lower-cased so it reads as part of
 * the sentence rather than as a label. Taken from the Studio's own pill
 * strings, so a draft is called the same thing in both places.
 */
const statusWord = computed<string>(() => t(`studio.status_${quiz.value.status}`).toLocaleLowerCase());

/*
 * Which verdict the last answer earned, as a key rather than a sentence. The
 * nested ternary this replaces built the English words inline, where no
 * translation could reach them.
 */
const verdictKey = computed<string>(() => {
    if (outcome.value?.correct) return 'correct';
    if (outcome.value?.failure_reason === 'timeout') return 'times_up';
    if (outcome.value?.failure_reason === 'focus_lost') return 'tab_left';

    return 'wrong';
});

const onKeydown = (event: KeyboardEvent): void => {
    if (props.unavailable || !hasKeyboardLayout.value || event.key !== 'Enter') return;
    if (phase.value === 'countdown' || isPlaying.value) return;

    event.preventDefault();
    start();
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Head :title="quiz.title" />

    <!-- R4.4 — unpublished, and not the creator -->
    <div v-if="unavailable" class="border-border-subtle bg-surface/60 rounded-xl border border-dashed px-6 py-16 text-center">
        <h1 class="font-display text-2xl">{{ quiz.title }}</h1>
        <p class="text-text-muted mt-2 text-sm">{{ t('quiz.unavailable_body') }}</p>
    </div>

    <div v-else class="max-w-2xl">
        <!-- ============================ the quiz page (paper) ============ -->
        <header class="mb-8">
            <h1 class="font-display text-3xl leading-tight sm:text-4xl">{{ quiz.title }}</h1>

            <div class="text-text-muted mt-3 flex items-center gap-2 text-sm">
                <img v-if="quiz.creator.avatar_url" :src="quiz.creator.avatar_url" alt="" class="size-6 rounded-full" />
                <span v-else class="bg-surface-sunken size-6 rounded-full" />
                <span>{{ quiz.creator.name }}</span>
            </div>

            <p v-if="quiz.description" class="text-text-muted mt-4 text-lg leading-relaxed">
                {{ quiz.description }}
            </p>

            <div class="text-text-muted mt-5 flex flex-wrap items-start gap-x-4 gap-y-2 text-sm">
                <span>{{ t('card.questions', { count: quiz.question_count }) }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ t('card.seconds_each', { count: quiz.seconds_per_question }) }}</span>
                <span aria-hidden="true">·</span>
                <span class="tabular-nums">{{ t('card.plays', { count: quiz.runs_count }) }}</span>
            </div>

            <p v-if="quiz.status !== 'published'" class="text-text-muted mt-4 text-xs">{{ t('quiz.only_you', { status: statusWord }) }}</p>
        </header>

        <!-- Start (R7.3) -->
        <section class="mb-10">
            <div class="flex flex-wrap items-center gap-4">
                <button
                    type="button"
                    :disabled="!quiz.is_playable"
                    class="bg-accent text-on-accent hover:bg-accent-hover w-full rounded-xl px-8 py-4 text-base font-medium transition-colors disabled:opacity-50 sm:w-auto sm:px-12"
                    @click="start"
                >
                    {{ t('quiz.start') }}
                </button>

                <!-- R10.3 — the mute toggle lives HERE, not in the top bar.
                     It still has to be reachable before a run begins, because
                     reaching for it mid-question costs you the run — but it
                     has no business on every catalogue and Studio page, which
                     is the only place it was ever seen. -->
                <SoundToggle v-if="quiz.is_playable" />
            </div>

            <p v-if="!quiz.is_playable" class="text-text-muted mt-3 text-sm">{{ t('quiz.no_questions') }}</p>
            <p v-else class="text-text-muted mt-3 text-xs">
                {{ t('quiz.how_it_scores') }}
                <span v-if="hasKeyboardLayout">{{ t('quiz.press_enter') }}</span>
            </p>

            <p v-if="error" class="text-danger-text mt-4 text-sm">{{ error }}</p>
        </section>

        <!-- Upvote (R7.3, R8.1) -->
        <div class="border-border-subtle mb-10 flex items-center gap-3 border-y py-4">
            <button
                v-if="can_vote"
                type="button"
                :disabled="voting"
                :aria-pressed="has_voted"
                :class="has_voted ? 'border-accent bg-accent text-on-accent' : 'border-border-strong hover:bg-surface-soft'"
                class="border-border-subtle rounded-lg border px-4 py-1.5 text-sm font-medium tabular-nums transition-colors disabled:opacity-60"
                :title="has_voted ? t('quiz.remove_upvote') : t('quiz.upvote')"
                @click="toggleVote"
            >
                <span aria-hidden="true">▲ {{ quiz.upvotes_count }}</span>
                <!-- The pressed state is already on the button; the label only
                     has to say what the number counts. -->
                <span class="sr-only">{{ t('card.upvotes', { count: quiz.upvotes_count }) }}</span>
            </button>

            <!-- R7.8 — clicking upvote as a guest prompts sign-in. -->
            <a
                v-else-if="!quiz.is_creator"
                href="/auth/google/redirect"
                class="border-border-strong hover:bg-surface-soft rounded-lg border px-4 py-1.5 text-sm font-medium tabular-nums"
            >
                <span aria-hidden="true">▲</span> {{ quiz.upvotes_count }}
            </a>

            <span v-else class="text-text-muted text-sm tabular-nums">
                <span aria-hidden="true">▲</span> {{ quiz.upvotes_count }} — {{ t('quiz.own_quiz') }}
            </span>
        </div>

        <!-- R7.4 / R7.5 -->
        <div class="mb-10 grid gap-8 sm:grid-cols-2">
            <section v-if="stats">
                <h2 class="label-eyebrow mb-3">{{ t('quiz.how_players_do') }}</h2>

                <div v-if="stats.has_enough_runs" class="space-y-1">
                    <p class="font-display text-2xl tabular-nums">
                        {{ averageScore }}<span class="text-text-muted text-lg"> / {{ stats.max_score }}</span>
                    </p>
                    <p class="text-text-muted text-sm tabular-nums">{{ t('quiz.average_score') }} · {{ averageScorePercent }}%</p>
                </div>

                <p v-else class="text-text-muted text-sm">{{ t('quiz.not_enough') }}</p>
            </section>

            <section v-if="your_stats">
                <h2 class="label-eyebrow mb-3">{{ t('quiz.your_stats') }}</h2>

                <div class="space-y-1">
                    <p class="font-display text-2xl tabular-nums">
                        {{ your_stats.best_score }}<span class="text-text-muted text-lg"> / {{ stats?.max_score }}</span>
                    </p>
                    <p class="text-text-muted text-sm">{{ t('quiz.best') }} · {{ t('quiz.attempts', { count: your_stats.attempts }) }}</p>
                </div>
            </section>
        </div>

        <!-- R8.3 — one mixed list of up to 12 -->
        <section v-if="suggestions?.length" class="mt-12">
            <h2 class="label-eyebrow mb-4">{{ t('quiz.try_next') }}</h2>

            <ul class="grid gap-4 sm:grid-cols-2">
                <li v-for="suggestion in suggestions" :key="suggestion.ulid">
                    <QuizCard :quiz="suggestion" />
                </li>
            </ul>
        </section>
    </div>

    <!-- ======================= the run takes the viewport ================= -->
    <Teleport to="body">
        <div
            v-if="inRun"
            class="night bg-bg text-text fixed inset-0 z-50 overflow-y-auto"
            role="dialog"
            aria-modal="true"
            :aria-label="t('play.playing', { title: quiz.title })"
        >
            <!-- The timer is the brightest, widest thing on screen. It freezes
                 during 'checking', which is the honest thing to show (R5.8). -->
            <div v-if="['question', 'checking', 'feedback'].includes(phase)" class="bg-surface-sunken fixed inset-x-0 top-0 h-1">
                <div class="bg-accent h-full transition-[width] duration-100 ease-linear" :style="{ width: `${timer.fraction.value * 100}%` }" />
            </div>

            <div class="mx-auto flex min-h-full max-w-3xl flex-col px-6 py-10">
                <div class="text-text-muted mb-10 flex items-baseline justify-between text-xs">
                    <span class="truncate">{{ quiz.title }}</span>

                    <span v-if="['question', 'checking', 'feedback'].includes(phase)" class="tabular-nums">
                        {{ questionNumber }} / {{ questionCount }}
                        <!-- R12.2 — the score is visible while playing, because
                             points depend on speed and a player who cannot see
                             it accumulating has no reason to hurry. -->
                        <span class="text-text ms-3 font-medium tabular-nums">{{ t('play.points_short', { count: score }) }}</span>
                        <span class="text-text-muted ms-3">
                            {{ isChecking ? t('play.checking') : t('play.seconds_short', { count: timer.secondsLeft.value }) }}
                        </span>
                    </span>
                </div>

                <Countdown v-if="phase === 'countdown'" :value="countdown" />

                <div v-else class="flex flex-1 flex-col justify-center">
                    <!-- Kept during feedback: the options stay visible so you
                         can see what you picked, and four answers with no
                         question above them is a riddle. It dims rather than
                         disappears, so the points line draws the eye. -->
                    <p
                        v-if="showOptions"
                        class="font-display mb-10 text-center text-2xl leading-snug transition-opacity sm:text-3xl"
                        :class="phase === 'feedback' ? 'opacity-60' : ''"
                    >
                        {{ prompt }}
                    </p>

                    <OptionGrid
                        v-if="showOptions"
                        :options="options"
                        :has-keyboard-layout="hasKeyboardLayout"
                        :disabled="phase !== 'question'"
                        :wrong-index="wrongIndex"
                        @choose="choose"
                    />

                    <!--
                        R12.3 — what the answer just earned. `aria-live` sits on
                        a region that is always rendered, with only its TEXT
                        swapping, because a live region inserted at the same
                        moment as its content is not reliably announced.
                    -->
                    <p v-if="showOptions" class="mt-8 min-h-8 text-center text-lg font-medium" aria-live="polite">
                        <template v-if="phase === 'feedback' && outcome">
                            <span :class="outcome.correct ? 'text-success-text' : 'text-danger-text'">
                                {{ t(`play.${verdictKey}`) }}
                            </span>
                            <span class="text-text ms-2 tabular-nums">+{{ outcome.points }}</span>
                        </template>
                    </p>

                    <RunResult v-if="result" :result="result" class="mt-10" @retry="start" @exit="exitRun" />
                </div>
            </div>
        </div>
    </Teleport>
</template>
