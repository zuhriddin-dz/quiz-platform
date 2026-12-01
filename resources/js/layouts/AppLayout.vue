<script setup lang="ts">
/**
 * R7.7 — top bar, left sidebar, content.
 *
 * Applied per page with `defineOptions({ layout: AppLayout })`, which keeps it
 * a persistent layout: Inertia does not re-mount it between visits, so the
 * sidebar does not flicker and the search box keeps focus.
 *
 * Colours come from semantic tokens only (see resources/css/app.css), so this
 * file names roles — surface, border-subtle, text-muted — and never a hue.
 */
import TopBar from '@/components/TopBar.vue';
import { useI18n } from '@/composables/useI18n';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const page = usePage();
const { t } = useI18n();

/*
 * R10.4 — the loading state, in one place rather than per page. Explore's
 * filters, the Studio's actions and every navigation go through Inertia, so
 * listening here covers all of them. Deliberately slight: a full-page spinner
 * on a 60ms local visit is worse than nothing.
 */
const loading = ref(false);

let stopStart: (() => void) | null = null;
let stopFinish: (() => void) | null = null;

onMounted(() => {
    stopStart = router.on('start', () => {
        loading.value = true;
    });

    stopFinish = router.on('finish', () => {
        loading.value = false;
    });
});

onBeforeUnmount(() => {
    stopStart?.();
    stopFinish?.();
});

const search = computed<string | null>(() => (page.props.filters as { q?: string | null } | undefined)?.q ?? null);

/* Shared by Inertia from config('app.name'), so the footer and the
 * legal pages always agree on what the site is called. */
const appName = computed<string>(() => (page.props.app_name as string | undefined) ?? 'Quiz');

const flash = computed(() => (page.props.flash ?? {}) as { status?: string | null; error?: string | null });
</script>

<template>
    <div class="bg-bg text-text min-h-screen">
        <!-- R10.4 — a thin indeterminate bar while a visit is in flight. -->
        <div v-if="loading" class="bg-surface-sunken fixed inset-x-0 top-0 z-50 h-0.5 overflow-hidden" role="status" :aria-label="t('nav.loading')">
            <div class="loading-bar bg-accent h-full w-1/3" />
        </div>

        <TopBar :search="search" />

        <!-- Flash messages from the lifecycle redirects (Phase 4). -->
        <div v-if="flash.status || flash.error" class="mx-auto max-w-7xl px-6 pt-5">
            <p v-if="flash.status" class="border-border-subtle bg-surface rounded-lg border px-4 py-3 text-sm" role="status">
                {{ flash.status }}
            </p>
            <p v-if="flash.error" class="border-danger-border bg-surface text-danger-text rounded-lg border px-4 py-3 text-sm" role="alert">
                {{ flash.error }}
            </p>
        </div>

        <!--
            One column, full width.

            There was a 208px "Recent plays" rail here. It was a player's own
            history shown beside everything — including, for a first-time
            visitor, an empty box reading "Nothing yet" next to the landing
            hero. It cost every page a fifth of its width to say nothing, and
            the same history is one click away under the avatar menu.
        -->
        <div class="mx-auto max-w-7xl px-6 py-10" :aria-busy="loading">
            <slot />
        </div>

        <!-- Google's OAuth consent screen requires both of these as public
             URLs, and a link nobody can find is not really public. Quiet, but
             on every page. -->
        <footer class="border-border-subtle mt-16 border-t">
            <div class="text-text-muted mx-auto flex max-w-7xl flex-wrap items-center gap-x-5 gap-y-2 px-6 py-6 text-xs">
                <span>{{ appName }}</span>
                <Link href="/privacy" class="hover:text-text underline underline-offset-4">{{ t('nav.privacy') }}</Link>
                <Link href="/terms" class="hover:text-text underline underline-offset-4">{{ t('nav.terms') }}</Link>
            </div>
        </footer>
    </div>
</template>

<style scoped>
.loading-bar {
    animation: slide 1s var(--ease-quick) infinite;
}

@keyframes slide {
    0% {
        transform: translateX(-100%);
    }
    100% {
        transform: translateX(300%);
    }
}

/* The global reduced-motion rule flattens the animation; give the bar a
   visible resting state so "loading" is still carried without movement. */
@media (prefers-reduced-motion: reduce) {
    .loading-bar {
        width: 100%;
        opacity: 0.5;
    }
}
</style>
