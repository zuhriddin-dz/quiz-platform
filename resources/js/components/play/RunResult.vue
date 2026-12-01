<script setup lang="ts">
/**
 * R5.10 + R12.4 — the end of a run.
 *
 * There is one result screen now, not two. Sudden death had a pass screen and
 * a fail screen because the outcome was binary; a run now ends with a score,
 * and the only thing that varies is how well it went.
 *
 * The correct answers are still NEVER shown. The quiz is replayable and the
 * shuffle is the only thing protecting it, so telling a player what they
 * missed would hand them the next run.
 *
 * "Attempt #N · Best X" appears only for signed-in players: a guest has no
 * stats row, so the server sends nulls.
 *
 * The confetti is a ~30-line canvas, deliberately not a dependency: one more
 * package for one moment of celebration is not worth the install.
 */
import { useI18n } from '@/composables/useI18n';
import type { CasualVerdict, FinishedVerdict } from '@/types/play';
import { computed, onMounted, ref } from 'vue';

const props = defineProps<{ result: FinishedVerdict | CasualVerdict }>();

defineEmits<{ (event: 'retry'): void; (event: 'exit'): void }>();

const { t } = useI18n();

const canvas = ref<HTMLCanvasElement | null>(null);

const percent = computed(() => (props.result.max_score === 0 ? 0 : Math.round((props.result.score / props.result.max_score) * 100)));

/**
 * What the headline says. Bands rather than a single message, because "78 out
 * of 100" means nothing to someone who has not played before — and because a
 * perfect run deserves to be named now that "passed" is gone.
 */
const headline = computed<string>(() => {
    if (props.result.correct_count === props.result.question_count) return t('result.perfect');
    if (percent.value >= 80) return t('result.strong');
    if (percent.value >= 50) return t('result.not_bad');
    if (props.result.correct_count > 0) return t('result.room');

    return t('result.tough');
});

/** A perfect run is the only thing worth confetti. */
const isPerfect = computed(() => props.result.correct_count === props.result.question_count);

const confetti = (): void => {
    const element = canvas.value;

    if (!element) return;

    // Honour a reduced-motion preference rather than overriding it.
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    const context = element.getContext('2d');

    if (!context) return;

    element.width = element.offsetWidth;
    element.height = element.offsetHeight;

    const pieces = Array.from({ length: 90 }, () => ({
        x: Math.random() * element.width,
        y: -20 - Math.random() * element.height,
        size: 4 + Math.random() * 5,
        speed: 1.5 + Math.random() * 2.5,
        drift: -0.6 + Math.random() * 1.2,
        spin: -0.1 + Math.random() * 0.2,
        angle: Math.random() * Math.PI,
        hue: Math.floor(Math.random() * 360),
    }));

    const started = performance.now();

    const draw = (): void => {
        context.clearRect(0, 0, element.width, element.height);

        for (const piece of pieces) {
            piece.y += piece.speed;
            piece.x += piece.drift;
            piece.angle += piece.spin;

            context.save();
            context.translate(piece.x, piece.y);
            context.rotate(piece.angle);
            context.fillStyle = `hsl(${piece.hue} 80% 65%)`;
            context.fillRect(-piece.size / 2, -piece.size / 2, piece.size, piece.size * 0.6);
            context.restore();
        }

        // Three seconds, then stop — a flourish, not a screensaver.
        if (performance.now() - started < 3000) {
            requestAnimationFrame(draw);
        } else {
            context.clearRect(0, 0, element.width, element.height);
        }
    };

    requestAnimationFrame(draw);
};

onMounted(() => {
    if (isPerfect.value) confetti();
});
</script>

<template>
    <section class="relative text-center" aria-live="polite">
        <canvas v-if="isPerfect" ref="canvas" class="pointer-events-none absolute inset-0 h-full w-full" aria-hidden="true" />

        <div class="relative space-y-3 py-8">
            <p class="label-eyebrow" :class="isPerfect ? 'text-success-text' : ''">{{ headline }}</p>

            <!-- The score is the result. Tabular figures so it does not shift
                 as the number lands. -->
            <p class="font-display text-4xl tabular-nums">
                {{ result.score }}<span class="text-text-muted text-2xl"> / {{ result.max_score }}</span>
            </p>

            <p class="text-text-muted text-sm tabular-nums">
                {{ t('result.of_right', { correct: result.correct_count, total: result.question_count }) }} · {{ percent }}%
            </p>

            <!-- R12.2 made this worth saying: two players with the same number
                 of right answers can finish on different scores, and a player
                 who does not know why would read it as a bug. -->
            <p v-if="result.correct_count > 0 && !isPerfect" class="text-text-muted text-xs">{{ t('result.faster_hint') }}</p>

            <!-- Signed-in players only; guests get nulls from the server. -->
            <p v-if="result.attempt !== null" class="text-text-muted text-sm tabular-nums">
                {{ t('result.attempt', { number: result.attempt }) }} ·
                <span v-if="result.is_best" class="text-success-text font-medium">{{ t('result.new_best') }}</span>
                <span v-else>{{ t('result.best_is', { score: result.best_score }) }}</span>
            </p>

            <div class="flex flex-wrap items-center justify-center gap-3 pt-4">
                <button type="button" class="btn btn-primary px-6 py-2.5" @click="$emit('retry')">{{ t('result.play_again') }}</button>

                <button type="button" class="btn btn-secondary px-5 py-2.5" @click="$emit('exit')">{{ t('result.back_to_quiz') }}</button>
            </div>

            <p class="text-text-muted pt-1 text-xs">{{ t('result.reshuffles') }}</p>
        </div>
    </section>
</template>
