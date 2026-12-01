<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import { router } from '@inertiajs/vue3';

const { locale, locales, t } = useI18n();

const choose = (code: string): void => {
    if (code === locale.value) return;

    router.post('/locale', { locale: code }, { preserveScroll: true });
};
</script>

<template>
    <div role="group" :aria-label="t('nav.language')" class="bg-surface-sunken flex shrink-0 rounded-lg p-0.5">
        <button
            v-for="option in locales"
            :key="option.code"
            type="button"
            :aria-pressed="option.code === locale"
            :aria-label="option.label"
            :class="option.code === locale ? 'bg-surface text-text shadow-[var(--shadow-card)]' : 'text-text-muted hover:text-text'"
            class="text-2xs rounded-md px-2 py-1 font-semibold tracking-wide uppercase transition-colors"
            @click="choose(option.code)"
        >
            {{ option.code }}
        </button>
    </div>
</template>
