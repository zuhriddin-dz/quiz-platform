<script setup lang="ts">
/**
 * GET /studio/quizzes/{quiz}/stats — R9.1 to R9.4.
 *
 * Three tables, one population. The banner at the top says which runs are
 * counted, because a creator who has test-played their own quiz will
 * otherwise wonder where those runs went.
 */
import ModeBadge from '@/components/ModeBadge.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({ layout: AppLayout });

type QuestionRow = {
    number: number;
    prompt: string;
    answers: number;
    correct: number;
    correct_rate: number | null;
    average_time_ms: number | null;
    most_picked_wrong_option: { index: number; text: string; picks: number } | null;
    failures: { wrong_answer: number; timeout: number; focus_lost: number };
};

type PlayerRow = {
    name: string;
    avatar_url: string | null;
    attempts: number;
    best_reached: number;
    passed: boolean;
    first_passed_at: string | null;
    last_played_at: string;
};

const props = defineProps<{
    quiz: {
        ulid: string;
        title: string;
        status: string;
        status_label: string;
        mode: 'strict' | 'casual';
        mode_label: string;
        seconds_per_question: number;
        is_self_reported: boolean;
    };
    analytics: {
        totals: {
            runs: number;
            passes: number;
            unique_players: number;
            unique_users: number;
            unique_guests: number;
            pass_rate: number | null;
        };
        questions: QuestionRow[];
        players: PlayerRow[];
        guests: {
            name: string;
            players: number;
            attempts: number;
            best_reached: number;
            passes: number;
            first_passed_at: string | null;
        } | null;
    };
}>();

const questionCount = computed(() => props.analytics.questions.length);

const percent = (value: number | null): string => (value === null ? '—' : `${Math.round(value * 100)}%`);

const seconds = (ms: number | null): string => (ms === null ? '—' : `${(ms / 1000).toFixed(1)}s`);

/** A rough bar, so the eye can find the hard question without reading rates. */
const barWidth = (value: number | null): string => (value === null ? '0%' : `${value * 100}%`);
</script>

<template>
    <Head :title="`Stats — ${quiz.title}`" />

    <div>
        <header class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-3xl leading-tight">{{ quiz.title }}</h1>

                <div class="text-text-muted mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                    <ModeBadge :mode="quiz.mode" :label="quiz.mode_label" />
                    <span>{{ quiz.status_label }}</span>
                    <span>{{ questionCount }} questions</span>
                    <span>{{ quiz.seconds_per_question }}s each</span>
                </div>
            </div>

            <Link href="/studio" class="text-sm underline">Back to Studio</Link>
        </header>

        <!-- R9.4 — casual results are self-reported -->
        <p v-if="quiz.is_self_reported" class="border-border-subtle bg-surface-soft text-text-muted mb-4 rounded-lg border p-4 text-sm">
            <strong>Self-reported.</strong> This is a casual quiz, so the browser ran the timer and reported the results. Correctness was re-checked
            on the server, but the times below are whatever each player's browser said they were.
        </p>

        <!-- The population, stated plainly. -->
        <p class="text-text-muted mb-8 text-xs">Counts finished runs only — abandoned runs are excluded, and so are your own test plays.</p>

        <!-- R9.1 -->
        <section class="mb-10">
            <h2 class="label-eyebrow mb-3">Totals</h2>

            <dl class="grid gap-4 sm:grid-cols-3">
                <div class="border-border-subtle rounded-lg border p-4">
                    <dt class="text-text-muted text-xs">Runs</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums">
                        {{ analytics.totals.runs }}
                    </dd>
                </div>

                <div class="border-border-subtle rounded-lg border p-4">
                    <dt class="text-text-muted text-xs">Unique players</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums">
                        {{ analytics.totals.unique_players }}
                    </dd>
                    <dd class="text-text-muted mt-1 text-xs">
                        {{ analytics.totals.unique_users }} signed in, {{ analytics.totals.unique_guests }} guest{{
                            analytics.totals.unique_guests === 1 ? '' : 's'
                        }}
                    </dd>
                </div>

                <div class="border-border-subtle rounded-lg border p-4">
                    <dt class="text-text-muted text-xs">Pass rate</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums">
                        {{ percent(analytics.totals.pass_rate) }}
                    </dd>
                    <dd class="text-text-muted mt-1 text-xs">{{ analytics.totals.passes }} of {{ analytics.totals.runs }}</dd>
                </div>
            </dl>
        </section>

        <!-- R9.2 -->
        <section class="mb-10">
            <h2 class="label-eyebrow mb-3">Per question</h2>

            <p v-if="analytics.totals.runs === 0" class="border-border-subtle text-text-muted rounded-lg border border-dashed p-6 text-sm">
                No finished runs yet.
            </p>

            <ol v-else class="space-y-3">
                <li v-for="question in analytics.questions" :key="question.number" class="border-border-subtle rounded-lg border p-4">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="font-medium">
                            <span class="text-text-muted">{{ question.number }}.</span>
                            {{ question.prompt }}
                        </p>

                        <p class="text-sm tabular-nums">
                            <span class="font-semibold">{{ percent(question.correct_rate) }}</span>
                            <span class="text-text-muted"> correct</span>
                        </p>
                    </div>

                    <div class="bg-surface-sunken mt-2 h-1 overflow-hidden rounded">
                        <div class="bg-accent h-full" :style="{ width: barWidth(question.correct_rate) }" />
                    </div>

                    <dl class="text-text-muted mt-3 flex flex-wrap gap-x-6 gap-y-1 text-xs">
                        <div class="flex gap-1">
                            <dt>Reached by</dt>
                            <dd class="text-text-muted font-medium tabular-nums">
                                {{ question.answers }}
                            </dd>
                        </div>

                        <div class="flex gap-1">
                            <dt>Average time</dt>
                            <dd class="text-text-muted font-medium tabular-nums">
                                {{ seconds(question.average_time_ms) }}
                            </dd>
                        </div>

                        <div class="flex gap-1">
                            <dt>Wrong</dt>
                            <dd class="text-text-muted font-medium tabular-nums">
                                {{ question.failures.wrong_answer }}
                            </dd>
                        </div>

                        <div class="flex gap-1">
                            <dt>Timed out</dt>
                            <dd class="text-text-muted font-medium tabular-nums">
                                {{ question.failures.timeout }}
                            </dd>
                        </div>

                        <div class="flex gap-1">
                            <dt>Left the tab</dt>
                            <dd class="text-text-muted font-medium tabular-nums">
                                {{ question.failures.focus_lost }}
                            </dd>
                        </div>
                    </dl>

                    <p v-if="question.most_picked_wrong_option" class="text-text-muted mt-2 text-xs">
                        Most-picked wrong answer:
                        <span class="text-text-muted font-medium"> “{{ question.most_picked_wrong_option.text }}” </span>
                        ({{ question.most_picked_wrong_option.picks }} pick{{ question.most_picked_wrong_option.picks === 1 ? '' : 's' }})
                    </p>
                </li>
            </ol>
        </section>

        <!-- R9.3 -->
        <section>
            <h2 class="label-eyebrow mb-3">Per player</h2>

            <p
                v-if="analytics.players.length === 0 && !analytics.guests"
                class="border-border-subtle text-text-muted rounded-lg border border-dashed p-6 text-sm"
            >
                Nobody has finished a run yet.
            </p>

            <div v-else class="border-border-subtle overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-surface-soft text-text-muted text-xs tracking-wide uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-2 text-left font-medium">Player</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">Attempts</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">Best</th>
                            <th scope="col" class="px-4 py-2 text-left font-medium">First passed</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y">
                        <tr v-for="player in analytics.players" :key="player.name + player.last_played_at">
                            <td class="px-4 py-2">
                                <span class="flex items-center gap-2">
                                    <img v-if="player.avatar_url" :src="player.avatar_url" :alt="player.name" class="size-6 rounded-full" />
                                    <span v-else class="bg-surface-sunken size-6 rounded-full" />
                                    <span>{{ player.name }}</span>
                                    <span
                                        v-if="player.passed"
                                        class="border-border-subtle text-2xs text-success-text inline-flex items-center rounded-md border px-2 py-0.5 font-semibold tracking-wide uppercase"
                                    >
                                        Passed
                                    </span>
                                </span>
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ player.attempts }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ player.best_reached }}/{{ questionCount }}</td>
                            <td class="px-4 py-2">{{ player.first_passed_at ?? '—' }}</td>
                        </tr>

                        <!-- R9.3 — one row for every guest, together. -->
                        <tr v-if="analytics.guests" class="bg-surface-soft">
                            <td class="px-4 py-2">
                                <span class="font-medium">Guests</span>
                                <span class="text-text-muted ml-2 text-xs">
                                    {{ analytics.guests.players }} player{{ analytics.guests.players === 1 ? '' : 's'
                                    }}<span v-if="analytics.guests.passes > 0"> , {{ analytics.guests.passes }} passed</span>
                                </span>
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums">
                                {{ analytics.guests.attempts }}
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ analytics.guests.best_reached }}/{{ questionCount }}</td>
                            <td class="px-4 py-2">{{ analytics.guests.first_passed_at ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="text-text-muted mt-2 text-xs">Guests are grouped together — they have no account to attribute a run to.</p>
        </section>
    </div>
</template>
