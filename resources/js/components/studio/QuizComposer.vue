<script setup lang="ts">
/**
 * The AI composer — the first thing in the Studio.
 *
 * It replaced a "Generate with AI" link to a separate page. A link is a thing
 * you have to already know you want; a composer sitting open on the page you
 * land on is the thing itself. Discovering the feature now costs nothing.
 *
 * It posts to the same `POST /studio/quizzes/generate` endpoint the separate
 * page used, so the server contract is unchanged — including the rate limit
 * and every failure message.
 *
 * Shape: a prompt, an optional file, and the two play settings that are not
 * generated (how many questions, how long each one lasts). Those sit in a
 * quiet row rather than a panel, because most creators will leave them.
 */
import { useI18n } from '@/composables/useI18n';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{
    generation: {
        enabled: boolean;
        default_questions: number;
        min_questions: number;
        max_questions: number;
        max_prompt_characters: number;
        max_upload_megabytes: number;
        accepts: string[];
        supports_pdf: boolean;
    };
}>();

const form = useForm<{
    brief: string;
    source: File | null;
    question_count: number;
    seconds_per_question: number;
}>({
    brief: '',
    source: null,
    question_count: props.generation.default_questions,
    seconds_per_question: 6,
});

const { t } = useI18n();

const fileInput = ref<HTMLInputElement | null>(null);
const dragging = ref(false);

const take = (file: File | undefined): void => {
    form.source = file ?? null;
    form.clearErrors('source');
};

const onPick = (event: Event): void => take((event.target as HTMLInputElement).files?.[0]);

/*
 * Drag and drop is an ENHANCEMENT. The label-wrapped input underneath is the
 * real control, so the whole thing still works from the keyboard and for
 * anyone who cannot drag — 2.5.7 wants a single-pointer path to the same
 * result, and clicking the zone is it.
 */
const onDrop = (event: DragEvent): void => {
    dragging.value = false;
    take(event.dataTransfer?.files?.[0]);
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

/** Advisory only — the request re-checks it and is the one that decides. */
const ready = computed(() => form.brief.trim() !== '' || form.source !== null);

/* Inertia switches to multipart by itself once a File is in the payload. */
const submit = (): void => {
    if (!ready.value) return;
    form.post('/studio/quizzes/generate', { preserveScroll: true });
};
</script>

<template>
    <section class="surface-ai p-6 sm:p-8" :class="form.processing ? 'surface-ai-busy' : ''" aria-labelledby="composer-heading">
        <div class="flex flex-wrap items-center gap-3">
            <span class="badge-ai">
                <svg class="size-3" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
                    <path d="M6 0l1.3 3.4L10.7 4.7 7.3 6 6 9.4 4.7 6 1.3 4.7 4.7 3.4z" />
                </svg>
                {{ t('composer.badge') }}
            </span>
            <h2 id="composer-heading" class="font-display text-xl">{{ t('composer.heading') }}</h2>
        </div>

        <p class="text-text-muted mt-2 text-sm">{{ t('composer.lead') }}</p>

        <!-- Whatever went wrong, above the controls, because after a failure
             it is the first thing to read. -->
        <p v-if="form.errors.generate" class="border-danger-border text-danger-text mt-5 rounded-lg border px-4 py-3 text-sm" role="alert">
            {{ form.errors.generate }}
        </p>

        <form class="mt-5" @submit.prevent="submit">
            <label for="brief" class="sr-only">{{ t('composer.heading') }}</label>
            <textarea
                id="brief"
                v-model="form.brief"
                rows="4"
                :maxlength="generation.max_prompt_characters"
                :disabled="form.processing"
                :placeholder="t('composer.placeholder')"
                class="border-border-strong bg-surface w-full resize-y rounded-lg border px-4 py-3 text-base disabled:opacity-60"
            />
            <p v-if="form.errors.brief" class="text-danger-text mt-1 text-sm">{{ form.errors.brief }}</p>

            <!-- File: a drop zone wrapped around a real input. -->
            <label
                class="mt-3 flex cursor-pointer flex-wrap items-center gap-3 rounded-lg border border-dashed px-4 py-3 text-sm transition-colors"
                :class="dragging ? 'border-accent bg-accent-surface' : 'border-border-strong'"
                @dragover.prevent="dragging = true"
                @dragleave.prevent="dragging = false"
                @drop.prevent="onDrop"
            >
                <input
                    ref="fileInput"
                    type="file"
                    class="sr-only"
                    :accept="generation.accepts.join(',')"
                    :disabled="form.processing"
                    @change="onPick"
                />

                <svg
                    class="text-text-muted size-4 shrink-0"
                    viewBox="0 0 16 16"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.4"
                    aria-hidden="true"
                >
                    <path
                        d="M8 11V3m0 0L5 6m3-3l3 3M2.5 11v1.5A1.5 1.5 0 004 14h8a1.5 1.5 0 001.5-1.5V11"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    />
                </svg>

                <template v-if="form.source">
                    <span class="truncate font-medium">{{ form.source.name }}</span>
                    <span class="text-text-muted tabular-nums">{{ fileSize }}</span>
                    <button type="button" class="text-text-muted ms-auto underline" @click.prevent="clearFile">{{ t('composer.remove') }}</button>
                </template>
                <template v-else>
                    <span class="text-text-muted">
                        {{ t('composer.drop_file') }}
                        <span class="text-accent-text underline underline-offset-4">{{ t('composer.browse') }}</span>
                        <span class="hidden sm:inline">
                            — {{ t('composer.up_to', { types: generation.accepts.join(', '), size: generation.max_upload_megabytes }) }}
                        </span>
                    </span>
                </template>
            </label>

            <p v-if="!generation.supports_pdf" class="text-text-muted mt-2 text-xs">{{ t('composer.no_pdf') }}</p>
            <p v-if="form.errors.source" class="text-danger-text mt-1 text-sm">{{ form.errors.source }}</p>

            <!-- Settings and the action. Quiet, because most creators leave them. -->
            <div class="mt-4 flex flex-wrap items-end gap-x-5 gap-y-3">
                <div>
                    <label for="count" class="text-text-muted block text-xs">{{ t('composer.questions') }}</label>
                    <input
                        id="count"
                        v-model.number="form.question_count"
                        type="number"
                        :min="generation.min_questions"
                        :max="generation.max_questions"
                        :disabled="form.processing"
                        class="border-border-strong bg-surface mt-1 w-20 rounded-lg border px-3 py-2 text-base tabular-nums sm:text-sm"
                    />
                </div>

                <div>
                    <label for="seconds" class="text-text-muted block text-xs">{{ t('composer.seconds_each') }}</label>
                    <input
                        id="seconds"
                        v-model.number="form.seconds_per_question"
                        type="number"
                        min="2"
                        max="10"
                        :disabled="form.processing"
                        class="border-border-strong bg-surface mt-1 w-20 rounded-lg border px-3 py-2 text-base tabular-nums sm:text-sm"
                    />
                </div>

                <button type="submit" :disabled="form.processing || !ready" class="btn btn-primary ms-auto px-6 py-2.5">
                    {{ form.processing ? t('composer.generating') : t('composer.generate') }}
                </button>
            </div>

            <p v-if="form.errors.question_count" class="text-danger-text mt-1 text-sm">{{ form.errors.question_count }}</p>

            <!-- A model call can take most of a minute. Say so, and keep
                 saying it: a dead button reads as a broken one. -->
            <p v-if="form.processing" class="text-text-muted mt-3 text-sm" role="status" aria-live="polite">
                {{ t('composer.takes_a_while') }}
            </p>
        </form>
    </section>
</template>
