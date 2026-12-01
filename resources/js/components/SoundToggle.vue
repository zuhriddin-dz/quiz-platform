<script setup lang="ts">
/**
 * R10.3 — the mute toggle, remembered per device.
 *
 * It sits beside the Start button on a quiz page. It must be reachable BEFORE
 * a run begins, because reaching for it mid-question costs you the run — but
 * it used to live in the global top bar, which meant a speaker icon on the
 * catalogue, My plays and every Studio page, none of which make a sound.
 *
 * Labelled, not icon-only. Next to a large primary button a bare speaker glyph
 * is a guess; the word says which state you are in and which way the press
 * will take you, and the icon reinforces it.
 */
import { useI18n } from '@/composables/useI18n';
import { useSound } from '@/composables/useSound';

const { muted, toggleMuted } = useSound();
const { t } = useI18n();
</script>

<template>
    <button type="button" class="btn btn-secondary" :aria-pressed="muted" @click="toggleMuted">
        <!-- Speaker, crossed out when muted. The state is carried by the
             label as well, so it survives greyscale and a missed icon. -->
        <svg class="size-4 shrink-0" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="M4 8h2l3-3v10l-3-3H4z" fill="currentColor" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round" />
            <template v-if="muted">
                <path d="M12 8l4 4m0-4l-4 4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
            </template>
            <template v-else>
                <path d="M12.5 7.5a3.5 3.5 0 010 5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
                <path d="M14.5 5.5a6.5 6.5 0 010 9" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
            </template>
        </svg>

        {{ muted ? t('quiz.sound_off') : t('quiz.sound_on') }}
    </button>
</template>
