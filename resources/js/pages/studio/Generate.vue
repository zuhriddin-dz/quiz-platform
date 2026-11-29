<script setup lang="ts">
/**
 * R11.1 — generate a draft from a description, a file, or both.
 *
 * The page is laid out in the order the creator decides things: what it is
 * about, then what to build it from, then how it plays. Mode and timer come
 * last and are pre-filled, because they are the parts most creators will
 * leave alone.
 *
 * Two pieces of honesty are built into it rather than bolted on:
 *
 *   - It says, before the button is pressed, that the result is a draft and
 *     that the creator reviews it. Nothing here publishes anything, and a
 *     creator should not have to discover that by trying it.
 *
 *   - While it is working it says so plainly and keeps saying it. A model call
 *     can take most of a minute, which is long enough that a silent button
 *     reads as broken.
 */
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineOptions({ layout: AppLayout });

const props = defineProps<{
    modes: { value: string; label: string }[];
    limits: {
        default_questions: number;
        min_questions: number;
        max_questions: number;
        max_prompt_characters: number;
        max_upload_megabytes: number;
    };
    accepts: string[];
    supports_pdf: boolean;
}>();

const form = useForm<{
    brief: string;
    source: File | null;
    question_count: number;
    mode: string;
    seconds_per_question: number;
}>({
    brief: '',
    source: null,
    question_count: props.limits.default_questions,
    mode: 'strict',
    seconds_per_question: 6,
});

/* The native file input is kept but visually replaced, so the control shows
 * the chosen filename in this app's own type rather than the browser's. */
const fileInput = ref<HTMLInputElement | null>(null);

const onFileChange = (event: Event): void => {
    const [file] = (event.target as HTMLInputElement).files ?? [];
    form.source = file ?? null;
    form.clearErrors('source');
};

const clearFile = (): void => {
    form.source = null;
    if (fileInput.value) fileInput.value.value = '';
};

const fileSize = computed<string>(() => {
    if (!form.source) return '';
    const kb = form.source.size / 1024;
    return kb < 1024 ? `${Math.max(1, Math.round(kb))} KB` : `${(kb / 1024).toFixed(1)} MB`;
});

const acceptAttribute = computed(() => props.accepts.join(','));

/* Advisory, and matched by the request's own check — the server decides. */
const hasInput = computed(() => form.brief.trim() !== '' || form.source !== null);

/* Inertia sends multipart automatically once a File is in the payload, so
 * there is nothing to configure here. */
const submit = (): void => {
    form.post('/studio/quizzes/generate', { preserveScroll: true });
};
</script>

<template>
    <Head title="Generate a quiz" />

    <main class="mx-auto max-w-xl px-6 py-10">
        <header class="mb-8 flex items-baseline justify-between gap-4">
            <h1 class="font-display text-3xl leading-tight">Generate a quiz</h1>
            <Link href="/studio" class="text-sm underline">Back to Studio</Link>
        </header>

        <p class="text-text-muted mb-8">
            Describe a topic, attach something to build from, or both. You get a
            <strong class="text-text font-semibold">draft</strong> to review — nothing is published until you publish it.
        </p>

        <!-- Whatever went wrong, in the creator's terms. Above the form, because
             after a failure this is the first thing to read. -->
        <p v-if="form.errors.generate" class="border-danger-border text-danger-text mb-6 rounded-lg border px-4 py-3 text-sm" role="alert">
            {{ form.errors.generate }}
        </p>

        <form class="space-y-8" @submit.prevent="submit">
            <!-- What it is about -->
            <div>
                <label for="brief" class="block text-sm font-medium">What should it cover?</label>
                <p class="text-text-muted mt-1 text-xs">A topic, a syllabus, a word list — as much or as little as you like.</p>

                <textarea
                    id="brief"
                    v-model="form.brief"
                    rows="5"
                    :maxlength="limits.max_prompt_characters"
                    placeholder="e.g. B2 English phrasal verbs about travel and transport"
                    class="border-border-subtle bg-surface mt-2 w-full rounded-lg border px-3 py-2"
                />

                <p v-if="form.errors.brief" class="text-danger-text mt-1 text-sm">
                    {{ form.errors.brief }}
                </p>
            </div>

            <!-- What to build it from -->
            <div>
                <label for="source" class="block text-sm font-medium">
                    Source file <span class="text-text-muted font-normal">(optional)</span>
                </label>
                <p class="text-text-muted mt-1 text-xs">
                    {{ accepts.join(', ') }} — up to {{ limits.max_upload_megabytes }} MB. It is read once to write the questions and never stored.
                </p>

                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <input
                        id="source"
                        ref="fileInput"
                        type="file"
                        :accept="acceptAttribute"
                        class="border-border-subtle bg-surface text-text-muted file:border-border-subtle file:bg-surface-soft file:text-text block w-full cursor-pointer rounded-lg border text-sm file:mr-3 file:cursor-pointer file:rounded-l-lg file:border-0 file:border-r file:px-3 file:py-2 file:text-sm file:font-medium"
                        @change="onFileChange"
                    />
                </div>

                <p v-if="form.source" class="text-text-muted mt-2 flex items-center gap-2 text-xs">
                    <span class="truncate font-medium">{{ form.source.name }}</span>
                    <span class="text-text-muted tabular-nums">{{ fileSize }}</span>
                    <button type="button" class="underline" @click="clearFile">Remove</button>
                </p>

                <p v-if="!supports_pdf" class="text-text-muted mt-2 text-xs">
                    PDF reading is not installed on this server. Paste the text above instead.
                </p>

                <p v-if="form.errors.source" class="text-danger-text mt-1 text-sm">
                    {{ form.errors.source }}
                </p>
            </div>

            <!-- How it plays. Pre-filled; most creators will leave it. -->
            <section>
                <h2 class="label-eyebrow">How it plays</h2>

                <div class="mt-3 space-y-6">
                    <div>
                        <label for="question_count" class="block text-sm font-medium"> Questions </label>
                        <input
                            id="question_count"
                            v-model.number="form.question_count"
                            type="number"
                            :min="limits.min_questions"
                            :max="limits.max_questions"
                            class="border-border-subtle bg-surface mt-1 w-24 rounded-lg border px-3 py-2 tabular-nums"
                        />
                        <p class="text-text-muted mt-1 text-xs">
                            Between {{ limits.min_questions }} and {{ limits.max_questions }}. You may get fewer if the source does not support that
                            many.
                        </p>
                        <p v-if="form.errors.question_count" class="text-danger-text mt-1 text-sm">
                            {{ form.errors.question_count }}
                        </p>
                    </div>

                    <fieldset>
                        <legend class="text-sm font-medium">Mode</legend>
                        <p class="text-text-muted mt-1 text-xs">
                            Strict is refereed by the server, one question at a time. Casual is checked in the browser and its results are labelled
                            self-reported.
                        </p>

                        <div class="mt-2 space-y-2">
                            <label v-for="mode in modes" :key="mode.value" class="flex items-center gap-2 text-sm">
                                <input v-model="form.mode" type="radio" :value="mode.value" />
                                {{ mode.label }}
                            </label>
                        </div>

                        <p v-if="form.errors.mode" class="text-danger-text mt-1 text-sm">
                            {{ form.errors.mode }}
                        </p>
                    </fieldset>

                    <div>
                        <label for="seconds" class="block text-sm font-medium"> Seconds per question </label>
                        <input
                            id="seconds"
                            v-model.number="form.seconds_per_question"
                            type="number"
                            min="2"
                            max="10"
                            class="border-border-subtle bg-surface mt-1 w-24 rounded-lg border px-3 py-2 tabular-nums"
                        />
                        <p class="text-text-muted mt-1 text-xs">Between 2 and 10.</p>
                        <p v-if="form.errors.seconds_per_question" class="text-danger-text mt-1 text-sm">
                            {{ form.errors.seconds_per_question }}
                        </p>
                    </div>
                </div>
            </section>

            <div class="flex items-center gap-4">
                <button
                    type="submit"
                    :disabled="form.processing || !hasInput"
                    class="bg-accent text-on-accent rounded-lg px-4 py-2 text-sm font-medium disabled:opacity-50"
                >
                    {{ form.processing ? 'Writing questions…' : 'Generate draft' }}
                </button>

                <!-- A model call can take most of a minute. Say what is
                     happening and that waiting is correct, rather than leaving
                     a dead button to be read as a failure. The bar is
                     indeterminate on purpose: there is no real progress to
                     report, and a fake percentage would be a lie. -->
                <p v-if="form.processing" class="text-text-muted text-sm" role="status" aria-live="polite">
                    This usually takes 10–40 seconds. Keep this tab open.
                </p>
            </div>

            <div v-if="form.processing" class="bg-surface-sunken h-1 overflow-hidden rounded" aria-hidden="true">
                <div class="bg-accent h-full w-1/3 animate-pulse rounded" />
            </div>
        </form>
    </main>
</template>
