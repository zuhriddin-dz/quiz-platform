<script setup lang="ts">
/**
 * R3.2 — the new-draft form. Quiz fields only; questions come next, in the
 * editor, because a new draft starts empty by design (R3.4).
 */
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({ layout: AppLayout });

defineProps<{ modes: { value: string; label: string }[] }>();

/* R11.5 — offered here too, because this is the page a creator is on at the
 * moment they realise they have a file and do not want to type 40 options. */
const aiEnabled = computed<boolean>(() => (usePage().props.ai as { enabled: boolean } | undefined)?.enabled ?? false);

const form = useForm({
    title: '',
    description: '',
    mode: 'strict',
    seconds_per_question: 6,
});

const submit = (): void => {
    form.post('/studio/quizzes');
};
</script>

<template>
    <Head title="New quiz" />

    <main class="mx-auto max-w-xl px-6 py-10">
        <h1 class="font-display text-3xl leading-tight">New quiz</h1>

        <p class="text-text-muted mt-2 mb-8 text-sm">
            You will add the questions yourself in the next step.<span v-if="aiEnabled">
                Or
                <Link href="/studio/quizzes/generate" class="underline">generate them with AI</Link>
                from a topic or a file.</span
            >
        </p>

        <form class="space-y-6" @submit.prevent="submit">
            <div>
                <label for="title" class="block text-sm font-medium">Title</label>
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
                    Description <span class="text-text-muted font-normal">(optional)</span>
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

            <fieldset>
                <legend class="text-sm font-medium">Mode</legend>

                <p class="text-text-muted mt-1 text-xs">
                    Strict is refereed by the server, one question at a time. Casual is checked in the browser and its results are labelled
                    self-reported. This cannot be changed once the quiz is published.
                </p>

                <div class="mt-2 space-y-2">
                    <label v-for="mode in modes" :key="mode.value" class="flex items-center gap-2 text-sm">
                        <input v-model="form.mode" type="radio" :value="mode.value" />
                        {{ mode.label }}
                    </label>
                </div>

                <p v-if="form.errors.mode" class="text-danger-text mt-1 text-sm">{{ form.errors.mode }}</p>
            </fieldset>

            <div>
                <label for="seconds" class="block text-sm font-medium"> Seconds per question </label>
                <input
                    id="seconds"
                    v-model.number="form.seconds_per_question"
                    type="number"
                    min="2"
                    max="10"
                    class="border-border-subtle mt-1 w-24 rounded-lg border px-3 py-2"
                />
                <p class="text-text-muted mt-1 text-xs">Between 2 and 10.</p>
                <p v-if="form.errors.seconds_per_question" class="text-danger-text mt-1 text-sm">
                    {{ form.errors.seconds_per_question }}
                </p>
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                class="bg-accent text-on-accent rounded-lg px-4 py-2 text-sm font-medium disabled:opacity-50"
            >
                Create draft
            </button>
        </form>
    </main>
</template>
