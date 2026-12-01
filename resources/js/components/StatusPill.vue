<script setup lang="ts">
defineProps<{
    /** success: a good outcome. neutral: a plain fact. quiet: a withdrawal. */
    tone?: 'success' | 'neutral' | 'quiet';
}>();
</script>

<template>
    <span
        class="border-border-subtle text-2xs inline-flex shrink-0 items-center gap-1.5 rounded-md border px-2 py-0.5 font-semibold tracking-wide uppercase"
        :class="{
            'text-success-text': tone === 'success',
            'text-text-muted': tone === 'neutral' || tone === undefined,
            'text-text-muted': tone === 'quiet',
        }"
    >
        <span v-if="tone === 'success'" aria-hidden="true" class="size-1.5 rounded-full bg-current" />
        <slot />
    </span>
</template>
