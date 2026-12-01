<script setup lang="ts">
/**
 * R10.4 — the error state.
 *
 * Before this, a 403 or a 404 fell through to Laravel's own error page: a
 * dead end with no top bar, no sidebar and no way back. Rendering them as an
 * Inertia page keeps the app's shell and gives the visitor somewhere to go.
 *
 * Only non-JSON requests reach here. The play loop's endpoints rely on real
 * status codes (403, 409, 422, 429), so `bootstrap/app.php` leaves those
 * alone — see docs/phase-10.md.
 */
import { useI18n } from '@/composables/useI18n';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({ layout: AppLayout });

const props = defineProps<{ status: number }>();

const { t } = useI18n();

/*
 * The statuses that have copy written for them, under `errors` in the language
 * files. This list has to agree with the `in_array` guard in
 * `bootstrap/app.php`, which is what decides whether a status renders this
 * page at all — anything outside it cannot reach here, so the generic pair
 * below is defence rather than a path anyone will see.
 */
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
