<script setup lang="ts">
import EmptyState from '@/components/EmptyState.vue';
import QuizCard from '@/components/QuizCard.vue';
import { useI18n } from '@/composables/useI18n';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({ layout: AppLayout });

type Card = {
    ulid: string;
    title: string;
    creator: { name: string; avatar_url: string | null };
    question_count: number;
    seconds_per_question: number;
    upvotes_count: number;
    runs_count: number;
};

const props = defineProps<{
    filters: { q: string | null; sort: string };
    quizzes: {
        data: Card[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
        current_page: number;
        last_page: number;
    };
}>();

const { t } = useI18n();

const SORTS = [
    { value: 'popular', key: 'explore.sort_popular' },
    { value: 'played', key: 'explore.sort_played' },
    { value: 'newest', key: 'explore.sort_newest' },
] as const;

/* The paginator writes HTML entities into its labels. A map, not a generic
   decoder, so no server-rendered HTML is put back into the page. */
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
    if (merged.sort && merged.sort !== 'popular') next.sort = merged.sort;

    router.get('/', next, { preserveState: false, preserveScroll: true });
};

const segment = (active: boolean): string => (active ? 'bg-surface text-text shadow-[var(--shadow-card)]' : 'text-text-muted hover:text-text');

const isLanding = computed(() => !props.filters.q && props.quizzes.current_page === 1);

const featured = computed(() => props.quizzes.data[0] ?? null);

/* Shared from HandleInertiaRequests, not a page prop. */
const signedIn = computed<boolean>(() => usePage().props.auth?.user != null);

const term = computed<string>(() => props.filters.q ?? '');
</script>

<template>
    <Head :title="t('explore.page_title')" />

    <div>
        <section v-if="isLanding" class="bg-accent-surface border-border-subtle mb-12 rounded-xl border px-6 py-12 sm:px-10 sm:py-16">
            <div class="measure">
                <h1 class="font-display text-3xl leading-tight sm:text-4xl">{{ t('explore.hero_title') }}</h1>

                <p class="mt-4 text-lg text-balance">{{ t('explore.hero_lead') }}</p>

                <p class="text-text-muted mt-2">{{ t('explore.hero_sub') }}</p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <Link v-if="featured" :href="`/q/${featured.ulid}`" class="btn btn-primary max-w-full px-6 py-3 text-base">
                        <span class="shrink-0">{{ t('explore.play_named') }}</span>
                        <span class="min-w-0 truncate">“{{ featured.title }}”</span>
                    </Link>

                    <a v-if="!signedIn" href="/auth/google/redirect" class="btn btn-secondary">{{ t('explore.sign_in_to_make') }}</a>
                    <Link v-else href="/studio/quizzes/create" class="btn btn-secondary">{{ t('explore.make_your_own') }}</Link>
                </div>
            </div>
        </section>

        <!-- The result header, for a search or a filtered view. -->
        <header v-else class="mb-8">
            <h1 class="font-display text-3xl leading-tight">
                {{ filters.q ? t('explore.results_for', { term }) : t('explore.all_quizzes') }}
            </h1>

            <p class="text-text-muted mt-2">{{ t('explore.total', { count: quizzes.total }) }}</p>
        </header>

        <div class="mb-5 flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
            <h2 v-if="isLanding" class="font-display text-xl">{{ t('explore.count_to_play', { count: quizzes.total }) }}</h2>

            <div class="ms-auto flex flex-wrap items-center gap-x-6 gap-y-3">
                <div class="flex items-center gap-2">
                    <span id="sort-label" class="label-eyebrow">{{ t('explore.sort') }}</span>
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
                            {{ t(sort.key) }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <EmptyState v-if="quizzes.data.length === 0 && filters.q" :title="t('explore.empty_filtered_title')" :body="t('explore.empty_filtered_body')">
            <template #action>
                <button
                    type="button"
                    class="border-border-strong hover:bg-surface-soft rounded-lg border px-4 py-2 text-sm font-medium"
                    @click="apply({ q: null })"
                >
                    {{ t('explore.clear_search') }}
                </button>
            </template>
        </EmptyState>

        <EmptyState v-else-if="quizzes.data.length === 0" :title="t('explore.empty_title')" :body="t('explore.empty_body')">
            <template #action>
                <Link
                    href="/studio/quizzes/create"
                    class="bg-accent text-on-accent hover:bg-accent-hover inline-block rounded-lg px-4 py-2 text-sm font-medium"
                >
                    {{ t('explore.create_one') }}
                </Link>
            </template>
        </EmptyState>

        <ul v-if="quizzes.data.length > 0" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <li v-for="quiz in quizzes.data" :key="quiz.ulid">
                <QuizCard :quiz="quiz" />
            </li>
        </ul>

        <nav v-if="quizzes.last_page > 1" class="mt-10 flex items-center justify-center gap-2" :aria-label="t('explore.pagination')">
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
