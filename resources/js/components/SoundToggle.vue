<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import { useSound } from '@/composables/useSound';

const { muted, toggleMuted } = useSound();
const { t } = useI18n();
</script>

<template>
    <button type="button" class="btn btn-secondary" :aria-pressed="muted" @click="toggleMuted">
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
