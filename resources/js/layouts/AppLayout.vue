<script setup lang="ts">
import TopBar from '@/components/TopBar.vue';
import { useI18n } from '@/composables/useI18n';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

const page = usePage();
const { t } = useI18n();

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

        <div class="mx-auto max-w-7xl px-6 py-10" :aria-busy="loading">
            <slot />
        </div>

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

@media (prefers-reduced-motion: reduce) {
    .loading-bar {
        width: 100%;
        opacity: 0.5;
    }
}
</style>
