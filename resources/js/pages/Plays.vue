<script setup lang="ts">
/**
 * GET /plays — My plays. R7.6.
 *
 * Every quiz the user has attempted, most recent first. An unpublished quiz
 * keeps its attempts and best result but shows as "Unavailable" with no
 * "Play again" (R4.4) — nothing is lost, it just cannot be replayed.
 */
import EmptyState from '@/components/EmptyState.vue';
import StatusPill from '@/components/StatusPill.vue';
import { useI18n } from '@/composables/useI18n';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineOptions({ layout: AppLayout });

type Play = {
    ulid: string;
    title: string;
    creator: { name: string; avatar_url: string | null };
    question_count: number;
    attempts: number;
    best_score: number;
    max_score: number;
    last_played_at: string;
    is_playable: boolean;
};

defineProps<{ plays: Play[] }>();

const { t } = useI18n();
</script>

<template>
    <Head :title="t('plays.title')" />

    <div>
        <header class="mb-8">
            <h1 class="font-display text-3xl leading-tight">{{ t('plays.title') }}</h1>
            <p class="text-text-muted mt-2">{{ t('plays.lead') }}</p>
        </header>

        <EmptyState v-if="plays.length === 0" :title="t('plays.empty_title')" :body="t('plays.empty_body')">
            <template #action>
                <Link href="/" class="bg-accent text-on-accent rounded-lg px-4 py-2 text-sm font-medium">{{ t('plays.browse') }}</Link>
            </template>
        </EmptyState>

        <ul v-else class="divide-border-subtle border-border-subtle bg-surface divide-y overflow-hidden rounded-xl border">
            <li v-for="play in plays" :key="play.ulid" class="flex items-start gap-4 p-4">
                <div class="min-w-0 flex-1">
                    <p class="flex items-center gap-2 font-medium">
                        <span class="truncate">{{ play.title }}</span>

                        <!-- Status (R7.6). Every row in this list has been
                             attempted by definition, so there is no longer a
                             condition here — the Passed pill it used to
                             alternate with went with R12.4. -->
                        <StatusPill tone="neutral">{{ t('plays.attempted') }}</StatusPill>

                        <!-- R4.4 — withdrawn, but the numbers below stay. -->
                        <StatusPill v-if="!play.is_playable" tone="quiet">{{ t('plays.unavailable') }}</StatusPill>
                    </p>

                    <p class="text-text-muted mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                        <span>{{ play.creator.name }}</span>
                        <span>{{ t('quiz.attempts', { count: play.attempts }) }}</span>
                        <span class="tabular-nums">{{ t('plays.best_of', { score: play.best_score, max: play.max_score }) }}</span>
                        <span>{{ t('plays.last_played', { date: play.last_played_at }) }}</span>
                    </p>
                </div>

                <Link
                    v-if="play.is_playable"
                    :href="`/q/${play.ulid}`"
                    class="text-accent-text shrink-0 text-sm font-medium underline underline-offset-4"
                >
                    {{ t('plays.play_again') }}
                </Link>
            </li>
        </ul>
    </div>
</template>
