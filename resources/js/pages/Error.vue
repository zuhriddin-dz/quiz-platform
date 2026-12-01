<script setup lang="ts">
import { useI18n } from '@/composables/useI18n';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({ layout: AppLayout });

const props = defineProps<{ status: number }>();

const { t } = useI18n();

const WRITTEN = [403, 404, 419, 429, 500, 503];

const copy = computed<{ title: string; body: string }>(() =>
    WRITTEN.includes(props.status)
        ? { title: t(`errors.${props.status}.title`), body: t(`errors.${props.status}.body`) }
        : { title: t('errors.generic_title'), body: t('errors.generic_body') },
);
</script>

<template>
    <Head :title="copy.title" />

    <div class="border-border-subtle bg-surface/60 rounded-xl border border-dashed px-6 py-16 text-center">
        <p class="label-eyebrow">{{ status }}</p>
        <h1 class="font-display mt-3 text-2xl">{{ copy.title }}</h1>
        <p class="text-text-muted mx-auto mt-2 max-w-md text-sm">{{ copy.body }}</p>

        <Link href="/" class="bg-accent text-on-accent mt-6 inline-block rounded-lg px-4 py-2 text-sm font-medium">{{ t('errors.back') }}</Link>
    </div>
</template>
