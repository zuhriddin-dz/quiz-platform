<script setup lang="ts">
/**
 * GET /studio/quizzes/{quiz}/stats — R9.1 to R9.4.
 *
 * Three tables, one population. The banner at the top says which runs are
 * counted, because a creator who has test-played their own quiz will
 * otherwise wonder where those runs went.
 */
import { useI18n } from '@/composables/useI18n';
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
    best_score: number;
    last_played_at: string;
};

const props = defineProps<{
    quiz: {
        ulid: string;
        title: string;
        status: string;
        status_label: string;
        seconds_per_question: number;
        is_self_reported: boolean;
    };
    analytics: {
        totals: {
            runs: number;
            unique_players: number;
            unique_users: number;
            unique_guests: number;
            best_score: number;
            average_score: number | null;
            average_score_fraction: number | null;
            max_score: number | null;
        };
        questions: QuestionRow[];
        players: PlayerRow[];
        guests: {
            name: string;
            players: number;
            attempts: number;
            best_score: number;
            last_played_at: string;
        } | null;
    };
}>();

const { t } = useI18n();

const questionCount = computed(() => props.analytics.questions.length);

const percent = (value: number | null): string => (value === null ? '—' : `${Math.round(value * 100)}%`);

const seconds = (ms: number | null): string => (ms === null ? '—' : t('stats.seconds_value', { value: (ms / 1000).toFixed(1) }));

/** A rough bar, so the eye can find the hard question without reading rates. */
const barWidth = (value: number | null): string => (value === null ? '0%' : `${value * 100}%`);
</script>

<template>
    <Head :title="t('studio.stats_title', { title: quiz.title })" />

    <div>
        <header class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-display text-3xl leading-tight">{{ quiz.title }}</h1>

                <div class="text-text-muted mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                    <span>{{ quiz.status_label }}</span>
                    <span>{{ t('card.questions', { count: questionCount }) }}</span>
                    <span>{{ t('card.seconds_each', { count: quiz.seconds_per_question }) }}</span>
                </div>
            </div>

            <Link href="/studio" class="text-sm underline">{{ t('studio.back_to_studio') }}</Link>
        </header>

        <!-- R9.4 — casual results are self-reported -->
        <p v-if="quiz.is_self_reported" class="border-border-subtle bg-surface-soft text-text-muted mb-4 rounded-lg border p-4 text-sm">
            <strong>{{ t('stats.self_reported_label') }}</strong> {{ t('stats.self_reported_body') }}
        </p>

        <!-- The population, stated plainly. -->
        <p class="text-text-muted mb-8 text-xs">{{ t('stats.population') }}</p>

        <!-- R9.1 -->
        <section class="mb-10">
            <h2 class="label-eyebrow mb-3">{{ t('stats.totals') }}</h2>

            <dl class="grid gap-4 sm:grid-cols-3">
                <div class="border-border-subtle rounded-lg border p-4">
                    <dt class="text-text-muted text-xs">{{ t('stats.runs') }}</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums">
                        {{ analytics.totals.runs }}
                    </dd>
                </div>

                <div class="border-border-subtle rounded-lg border p-4">
                    <dt class="text-text-muted text-xs">{{ t('stats.unique_players') }}</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums">
                        {{ analytics.totals.unique_players }}
                    </dd>
                    <dd class="text-text-muted mt-1 text-xs">
                        {{ t('stats.breakdown', { users: analytics.totals.unique_users, count: analytics.totals.unique_guests }) }}
                    </dd>
                </div>

                <div class="border-border-subtle rounded-lg border p-4">
                    <dt class="text-text-muted text-xs">{{ t('stats.average_score') }}</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums">
                        {{ analytics.totals.average_score === null ? '—' : Math.round(analytics.totals.average_score) }}
                        <span v-if="analytics.totals.max_score" class="text-text-muted text-base">/ {{ analytics.totals.max_score }}</span>
                    </dd>
                    <dd class="text-text-muted mt-1 text-xs tabular-nums">
                        {{ percent(analytics.totals.average_score_fraction) }} ·
                        {{ t('stats.best_short', { score: analytics.totals.best_score }) }}
                    </dd>
                </div>
            </dl>
        </section>

        <!-- R9.2 -->
        <section class="mb-10">
            <h2 class="label-eyebrow mb-3">{{ t('stats.per_question') }}</h2>

            <p v-if="analytics.totals.runs === 0" class="border-border-subtle text-text-muted rounded-lg border border-dashed p-6 text-sm">
                {{ t('stats.no_runs') }}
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
                            <span class="text-text-muted"> {{ t('stats.correct') }}</span>
                        </p>
                    </div>

                    <div class="bg-surface-sunken mt-2 h-1 overflow-hidden rounded">
                        <div class="bg-accent h-full" :style="{ width: barWidth(question.correct_rate) }" />
                    </div>

                    <dl class="text-text-muted mt-3 flex flex-wrap gap-x-6 gap-y-1 text-xs">
                        <div class="flex gap-1">
                            <dt>{{ t('stats.reached_by') }}</dt>
                            <dd class="text-text-muted font-medium tabular-nums">
                                {{ question.answers }}
                            </dd>
                        </div>

                        <div class="flex gap-1">
                            <dt>{{ t('stats.average_time') }}</dt>
                            <dd class="text-text-muted font-medium tabular-nums">
                                {{ seconds(question.average_time_ms) }}
                            </dd>
                        </div>

                        <div class="flex gap-1">
                            <dt>{{ t('stats.wrong') }}</dt>
                            <dd class="text-text-muted font-medium tabular-nums">
                                {{ question.failures.wrong_answer }}
                            </dd>
                        </div>

                        <div class="flex gap-1">
                            <dt>{{ t('stats.timed_out') }}</dt>
                            <dd class="text-text-muted font-medium tabular-nums">
                                {{ question.failures.timeout }}
                            </dd>
                        </div>

                        <div class="flex gap-1">
                            <dt>{{ t('stats.left_tab') }}</dt>
                            <dd class="text-text-muted font-medium tabular-nums">
                                {{ question.failures.focus_lost }}
                            </dd>
                        </div>
                    </dl>

                    <p v-if="question.most_picked_wrong_option" class="text-text-muted mt-2 text-xs">
                        {{ t('stats.most_picked') }}
                        <span class="text-text-muted font-medium"> “{{ question.most_picked_wrong_option.text }}” </span>
                        {{ t('stats.picks', { count: question.most_picked_wrong_option.picks }) }}
                    </p>
                </li>
            </ol>
        </section>

        <!-- R9.3 -->
        <section>
            <h2 class="label-eyebrow mb-3">{{ t('stats.per_player') }}</h2>

            <p
                v-if="analytics.players.length === 0 && !analytics.guests"
                class="border-border-subtle text-text-muted rounded-lg border border-dashed p-6 text-sm"
            >
                {{ t('stats.nobody') }}
            </p>

            <div v-else class="border-border-subtle overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-surface-soft text-text-muted text-xs tracking-wide uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-2 text-left font-medium">{{ t('stats.col_player') }}</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">{{ t('stats.col_attempts') }}</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">{{ t('stats.col_best') }}</th>
                            <th scope="col" class="px-4 py-2 text-left font-medium">{{ t('stats.col_last') }}</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y">
                        <tr v-for="player in analytics.players" :key="player.name + player.last_played_at">
                            <td class="px-4 py-2">
                                <span class="flex items-center gap-2">
                                    <img v-if="player.avatar_url" :src="player.avatar_url" :alt="player.name" class="size-6 rounded-full" />
                                    <span v-else class="bg-surface-sunken size-6 rounded-full" />
                                    <span>{{ player.name }}</span>
                                </span>
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ player.attempts }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ player.best_score }}</td>
                            <td class="px-4 py-2">{{ player.last_played_at }}</td>
                        </tr>

                        <!-- R9.3 — one row for every guest, together. -->
                        <tr v-if="analytics.guests" class="bg-surface-soft">
                            <td class="px-4 py-2">
                                <span class="font-medium">{{ t('stats.guests') }}</span>
                                <span class="text-text-muted ml-2 text-xs">
                                    {{ t('stats.guest_players', { count: analytics.guests.players }) }}
                                </span>
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums">
                                {{ analytics.guests.attempts }}
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ analytics.guests.best_score }}</td>
                            <td class="px-4 py-2">{{ analytics.guests.last_played_at ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <p class="text-text-muted mt-2 text-xs">{{ t('stats.guests_note') }}</p>
        </section>
    </div>
</template>
