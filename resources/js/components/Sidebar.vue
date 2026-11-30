<script setup lang="ts">
/**
 * R7.7 — the left sidebar.
 *
 * Signed-in only: the 5 most recently attempted quizzes and a "Show all"
 * link.
 *
 * Guests used to get a "Sign in to track your progress" card here. It was
 * removed: it took a 208px column away from the catalogue on the one page a
 * first-time visitor lands on, to repeat an invitation the top bar's Sign in
 * button already makes. AppLayout now renders no sidebar at all for guests,
 * so the content gets the width instead.
 */
import { Link, usePage } from '@inertiajs/vue3';

type RecentPlay = {
    ulid: string;
    title: string;
    best_reached: number;
    passed: boolean;
    is_playable: boolean;
};

const page = usePage();

const user = () => page.props.auth?.user ?? null;
const recent = () => (page.props.recent_plays ?? []) as RecentPlay[];
</script>

<template>
    <aside class="w-52 shrink-0 text-sm">
        <template v-if="user()">
            <h2 class="label-eyebrow mb-3">Recent plays</h2>

            <p v-if="recent().length === 0" class="text-text-muted">Nothing yet. Pick a quiz and see how far you get.</p>

            <ul v-else class="space-y-0.5">
                <li v-for="play in recent()" :key="play.ulid">
                    <Link
                        v-if="play.is_playable"
                        :href="`/q/${play.ulid}`"
                        class="hover:bg-surface-soft -mx-2 flex items-baseline gap-2 rounded-lg px-2 py-1.5"
                    >
                        <span class="min-w-0 flex-1 truncate">{{ play.title }}</span>
                        <span class="shrink-0 text-xs tabular-nums" :class="play.passed ? 'text-success-text' : 'text-text-muted'">
                            {{ play.passed ? 'passed' : play.best_reached }}
                        </span>
                    </Link>

                    <!-- Unpublished: still in history, no longer openable. -->
                    <span v-else class="text-text-muted -mx-2 flex items-baseline gap-2 px-2 py-1.5">
                        <span class="min-w-0 flex-1 truncate">{{ play.title }}</span>
                        <span class="shrink-0 text-xs">unavailable</span>
                    </span>
                </li>
            </ul>

            <Link
                v-if="recent().length > 0"
                href="/plays"
                class="text-text-muted hover:text-accent-text mt-4 inline-block text-xs font-medium underline underline-offset-4"
            >
                Show all
            </Link>
        </template>
    </aside>
</template>
