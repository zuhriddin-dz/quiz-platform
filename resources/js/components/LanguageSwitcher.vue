<script setup lang="ts">
/**
 * R14.1 — English, Russian, Uzbek, in the top bar.
 *
 * Always visible, never behind the avatar menu: a guest who cannot read the
 * page has to be able to change it before signing in, and that is exactly the
 * person the menu is hidden from.
 *
 * Two-letter codes on screen, the language's own name as the accessible name.
 * "RU" is legible to someone who reads neither of the other two, costs about
 * 90px for all three, and a screen reader still announces "Русский" rather
 * than spelling out letters.
 *
 * It posts rather than linking: see LocaleController for why the language is
 * not in the URL.
 */
import { useI18n } from '@/composables/useI18n';
import { router } from '@inertiajs/vue3';

const { locale, locales, t } = useI18n();

const choose = (code: string): void => {
    // Re-posting the language someone is already reading would cost a round
    // trip and a repaint to change nothing.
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
