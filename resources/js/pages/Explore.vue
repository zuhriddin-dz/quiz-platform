<script setup lang="ts">
/**
 * GET / — Explore. R7.1, R7.2.
 *
 * Published and listed quizzes only. Sorts, search and the mode filter all
 * live in the URL, so any view of Explore is a shareable link — which is why
 * each control does a GET rather than holding local state.
 */
import EmptyState from '@/components/EmptyState.vue';
import QuizCard from '@/components/QuizCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({ layout: AppLayout });

type Card = {
    ulid: string;
    title: string;
    creator: { name: string; avatar_url: string | null };
    mode: 'strict' | 'casual';
    mode_label: string;
    question_count: number;
    seconds_per_question: number;
    upvotes_count: number;
    runs_count: number;
};

const props = defineProps<{
    filters: { q: string | null; mode: string; sort: string };
    quizzes: {
        data: Card[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
        current_page: number;
        last_page: number;
    };
}>();

const SORTS = [
    { value: 'popular', label: 'Popular' },
    { value: 'played', label: 'Most played' },
    { value: 'newest', label: 'Newest' },
] as const;

const MODES = [
    { value: 'all', label: 'All' },
    { value: 'strict', label: 'Strict' },
    { value: 'casual', label: 'Casual' },
] as const;

/*
 * Laravel's paginator writes HTML entities into its labels — "&laquo; Previous",
 * "Next &raquo;". The old code rendered them with `v-html`, which was wrong
 * twice over: on the `<Link>` component `v-html` replaces the component's own
 * slot content rather than filling it (ESLint's
 * `vue/no-v-text-v-html-on-component`), and it put server-rendered HTML into
 * the page to display two punctuation marks.
 *
 * Decoding the entities the paginator actually emits gives real typographic
 * characters and no HTML at all. A generic decoder via `innerHTML` would
 * reintroduce exactly the injection surface this removes, so it is a map.
 */
const ENTITIES: Record<string, string> = {
    '&laquo;': '«',
    '&raquo;': '»',
    '&hellip;': '…',
    '&nbsp;': ' ',
};

const pageLabel = (label: string): string =>
    Object.entries(ENTITIES)
        .reduce((text, [entity, character]) => text.replaceAll(entity, character), label)
        .trim();

/** Keeps the other filters when one changes, and drops defaults from the URL. */
const apply = (changes: Record<string, string | null>): void => {
    const next: Record<string, string> = {};
    const merged = { ...props.filters, ...changes };

    if (merged.q) next.q = merged.q;
    if (merged.mode && merged.mode !== 'all') next.mode = merged.mode;
    if (merged.sort && merged.sort !== 'popular') next.sort = merged.sort;

    router.get('/', next, { preserveState: false, preserveScroll: true });
};

/*
 * Segmented controls rather than selects: three options each, always visible,
 * one tap instead of two — and the current state is readable without opening
 * anything.
 */
const segment = (active: boolean): string => (active ? 'bg-surface text-text shadow-[var(--shadow-card)]' : 'text-text-muted hover:text-text');

/*
 * Whether this view is the LANDING page or a result set. Searching or
 * filtering means the visitor already knows what they want, so the hero would
 * be in the way of the answer; page 2 means they are working through a list.
 */
const isLanding = computed(() => !props.filters.q && props.filters.mode === 'all' && props.quizzes.current_page === 1);

/*
 * The hero's primary action is a specific quiz, not a scroll link. A landing
 * page for a game should be one click from playing, and "Browse quizzes" on a
 * page that is already showing the quizzes is a button that does nothing.
 */
const featured = computed(() => props.quizzes.data[0] ?? null);

/* Shared from HandleInertiaRequests, not a page prop. */
const signedIn = computed<boolean>(() => usePage().props.auth?.user != null);
</script>

<template>
    <Head title="Explore" />

    <div>
        <!--
            The landing hero. Shown only when nothing is being searched or
            filtered: once a visitor has asked a question, the answer should be
            the first thing on screen.

            Measured against the accent tint it sits on: heading 16.06:1,
            body 6.00:1, button edge 4.47:1.
        -->
        <section v-if="isLanding" class="bg-accent-surface border-border-subtle mb-12 rounded-xl border px-6 py-12 sm:px-10 sm:py-16">
            <div class="measure">
                <h1 class="font-display text-3xl leading-tight sm:text-4xl">Words, against the clock.</h1>

                <p class="mt-4 text-lg text-balance">A few seconds a question and a single life. Miss one and the run is over.</p>

                <p class="text-text-muted mt-2">Nothing to sign up for — pick a quiz and see how far you get.</p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <Link v-if="featured" :href="`/q/${featured.ulid}`" class="btn btn-primary max-w-full px-6 py-3 text-base">
                        <span class="shrink-0">Play</span>
                        <span class="min-w-0 truncate">“{{ featured.title }}”</span>
                    </Link>

                    <a v-if="!signedIn" href="/auth/google/redirect" class="btn btn-secondary"> Sign in to make your own </a>
                    <Link v-else href="/studio/quizzes/create" class="btn btn-secondary"> Make your own </Link>
                </div>
            </div>
        </section>

        <!-- The result header, for a search or a filtered view. -->
        <header v-else class="mb-8">
            <h1 class="font-display text-3xl leading-tight">
                <template v-if="filters.q"> Results for “{{ filters.q }}” </template>
                <template v-else>All quizzes</template>
            </h1>

            <p class="text-text-muted mt-2">{{ quizzes.total }} quiz{{ quizzes.total === 1 ? '' : 'zes' }}.</p>
        </header>

        <!-- The catalogue. On the landing page it gets its own heading, so the
             grid reads as a section rather than as loose cards under a hero. -->
        <div class="mb-5 flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
            <h2 v-if="isLanding" class="font-display text-xl">{{ quizzes.total }} quiz{{ quizzes.total === 1 ? '' : 'zes' }} to play</h2>

            <div class="ms-auto flex flex-wrap items-center gap-x-6 gap-y-3">
                <div class="flex items-center gap-2">
                    <span id="mode-label" class="label-eyebrow">Mode</span>
                    <div role="group" aria-labelledby="mode-label" class="bg-surface-sunken flex rounded-lg p-0.5">
                        <button
                            v-for="mode in MODES"
                            :key="mode.value"
                            type="button"
                            :aria-pressed="filters.mode === mode.value"
                            :class="segment(filters.mode === mode.value)"
                            class="rounded-lg px-3 py-1 text-xs font-medium transition-colors"
                            @click="apply({ mode: mode.value })"
                        >
                            {{ mode.label }}
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <span id="sort-label" class="label-eyebrow">Sort</span>
                    <div role="group" aria-labelledby="sort-label" class="bg-surface-sunken flex rounded-lg p-0.5">
                        <button
                            v-for="sort in SORTS"
                            :key="sort.value"
                            type="button"
                            :aria-pressed="filters.sort === sort.value"
                            :class="segment(filters.sort === sort.value)"
                            class="rounded-lg px-3 py-1 text-xs font-medium transition-colors"
                            @click="apply({ sort: sort.value })"
                        >
                            {{ sort.label }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- R10.4 — two different empty states, because they need different
             answers: a filter that matched nothing is the user's doing, an
             empty site is ours. -->
        <EmptyState
            v-if="quizzes.data.length === 0 && (filters.q || filters.mode !== 'all')"
            title="Nothing matches those filters"
            body="Try a different word, or widen the mode filter."
        >
            <template #action>
                <button
                    type="button"
                    class="border-border-strong hover:bg-surface-soft rounded-lg border px-4 py-2 text-sm font-medium"
                    @click="apply({ q: null, mode: 'all' })"
                >
                    Clear filters
                </button>
            </template>
        </EmptyState>

        <EmptyState
            v-else-if="quizzes.data.length === 0"
            title="No published quizzes yet"
            body="A quiz is a single set of 5 to 15 questions. Be the first to publish one."
        >
            <template #action>
                <Link
                    href="/studio/quizzes/create"
                    class="bg-accent text-on-accent hover:bg-accent-hover inline-block rounded-lg px-4 py-2 text-sm font-medium"
                >
                    Create a quiz
                </Link>
            </template>
        </EmptyState>

        <ul v-if="quizzes.data.length > 0" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <li v-for="quiz in quizzes.data" :key="quiz.ulid">
                <QuizCard :quiz="quiz" />
            </li>
        </ul>

        <nav v-if="quizzes.last_page > 1" class="mt-10 flex items-center justify-center gap-2" aria-label="Pagination">
            <template v-for="link in quizzes.links" :key="link.label">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    :aria-current="link.active ? 'page' : undefined"
                    :class="link.active ? 'border-border-strong bg-surface font-medium' : 'text-text-muted hover:bg-surface-soft border-transparent'"
                    class="border-border-subtle rounded-lg border px-3 py-1.5 text-sm"
                >
                    {{ pageLabel(link.label) }}
                </Link>
                <span v-else class="text-text-muted px-3 py-1.5 text-sm" aria-hidden="true">
                    {{ pageLabel(link.label) }}
                </span>
            </template>
        </nav>
    </div>
</template>
