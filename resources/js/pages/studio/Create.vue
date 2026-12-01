<script setup lang="ts">
/**
 * R3.2 — the new-draft form. Quiz fields only; questions come next, in the
 * editor, because a new draft starts empty by design (R3.4).
 */
import { useI18n } from '@/composables/useI18n';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({ layout: AppLayout });

/* R11.5 — offered here too, because this is the page a creator is on at the
 * moment they realise they have a file and do not want to type 40 options.
 * It points at /studio, where the composer now lives. */
const { t } = useI18n();

const aiEnabled = computed<boolean>(() => (usePage().props.ai as { enabled: boolean } | undefined)?.enabled ?? false);

const form = useForm({
    title: '',
    description: '',
    seconds_per_question: 6,
});

const submit = (): void => {
    form.post('/studio/quizzes');
};
</script>

<template>
    <Head :title="t('studio.new_quiz')" />

    <main class="mx-auto max-w-xl">
        <h1 class="font-display text-3xl leading-tight">{{ t('studio.new_quiz') }}</h1>

        <!-- The AI alternative is one whole clause inside the link, not a
             sentence with a link in the middle of it: a translator moving the
             words around cannot be expected to keep three fragments in the
             right order, and in Russian the verb lands somewhere else. -->
        <p class="text-text-muted mt-2 mb-8 text-sm">
            {{ t('create.lead') }}
            <Link v-if="aiEnabled" href="/studio" class="underline">{{ t('create.lead_ai') }}</Link>
        </p>

        <form class="space-y-6" @submit.prevent="submit">
            <div>
                <label for="title" class="block text-sm font-medium">{{ t('create.field_title') }}</label>
                <input
                    id="title"
                    v-model="form.title"
                    type="text"
                    maxlength="80"
                    class="border-border-subtle mt-1 w-full rounded-lg border px-3 py-2"
                />
                <p v-if="form.errors.title" class="text-danger-text mt-1 text-sm">{{ form.errors.title }}</p>
            </div>

            <div>
                <label for="description" class="block text-sm font-medium">
                    {{ t('create.field_description') }} <span class="text-text-muted font-normal">{{ t('create.optional') }}</span>
                </label>
                <textarea
                    id="description"
                    v-model="form.description"
                    rows="3"
                    maxlength="500"
                    class="border-border-subtle mt-1 w-full rounded-lg border px-3 py-2"
                />
                <p v-if="form.errors.description" class="text-danger-text mt-1 text-sm">
                    {{ form.errors.description }}
                </p>
            </div>

            <div>
                <label for="seconds" class="block text-sm font-medium">{{ t('create.field_seconds') }}</label>
                <input
                    id="seconds"
                    v-model.number="form.seconds_per_question"
                    type="number"
                    min="2"
                    max="10"
                    class="border-border-subtle mt-1 w-24 rounded-lg border px-3 py-2"
                />
                <p class="text-text-muted mt-1 text-xs">{{ t('create.seconds_hint') }}</p>
                <p v-if="form.errors.seconds_per_question" class="text-danger-text mt-1 text-sm">
                    {{ form.errors.seconds_per_question }}
                </p>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="bg-accent text-on-accent rounded-lg px-4 py-2 text-sm font-medium disabled:opacity-50"
            >
                {{ t('create.submit') }}
            </button>
        </form>
    </main>
</template>
