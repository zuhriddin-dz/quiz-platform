<script setup lang="ts">
defineProps<{ title: string; body?: string }>();
</script>

<template>
    <div class="border-border-subtle bg-surface/60 rounded-xl border border-dashed px-6 py-14 text-center">
        <p class="font-display text-xl">{{ title }}</p>
        <p v-if="body" class="text-text-muted mx-auto mt-2 max-w-sm text-sm">{{ body }}</p>

        <div v-if="$slots.action" class="mt-6">
            <slot name="action" />
        </div>
    </div>
</template>
