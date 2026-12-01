<script setup lang="ts">
/**
 * R3.2 + R3.3 — the editor. One form, one save.
 *
 * Questions are edited in place and PUT as a whole list, because the spec's
 * route table has no question endpoints. Removing a row and saving deletes
 * that question; adding a row and saving creates it.
 *
 * Nothing here blocks an incomplete question (R3.4). The counters below tell
 * the creator what publishing will still require, but Save always works.
 */
import { useI18n } from '@/composables/useI18n';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

defineOptions({ layout: AppLayout });

type QuestionForm = {
    id: number | null;
    prompt: string;
    options: string[];
    correct_option_index: number | null;
};

const props = defineProps<{
    publishable_question_range: [number, number];
    quiz: {
        ulid: string;
        title: string;
        description: string | null;
        seconds_per_question: number;
        questions: QuestionForm[];
    };
}>();

const { t } = useI18n();

const OPTION_COUNT = 4;

const blankQuestion = (): QuestionForm => ({
    id: null,
    prompt: '',
    options: Array.from({ length: OPTION_COUNT }, () => ''),
    correct_option_index: null,
});

const form = useForm({
    title: props.quiz.title,
    description: props.quiz.description ?? '',
    seconds_per_question: props.quiz.seconds_per_question,
    questions: props.quiz.questions.map((question) => ({
        ...question,
        // A stored question may have fewer than four filled options; the
        // editor always shows four inputs.
        options: [...question.options, ...Array(OPTION_COUNT).fill('')].slice(0, OPTION_COUNT),
    })),
});

const [minQuestions, maxQuestions] = props.publishable_question_range;

const addQuestion = (): void => {
    if (form.questions.length < maxQuestions) {
        form.questions.push(blankQuestion());
    }
};

const removeQuestion = (index: number): void => {
    form.questions.splice(index, 1);
};

/** Mirrors Question::isComplete() on the server — advisory only. */
const isComplete = (question: QuestionForm): boolean => {
    if (question.prompt.trim() === '' || question.correct_option_index === null) {
        return false;
    }

    const options = question.options.map((option) => option.trim());

    if (options.length !== OPTION_COUNT || options.some((option) => option === '')) {
        return false;
    }

    return new Set(options.map((option) => option.toLowerCase())).size === OPTION_COUNT;
};

const completeCount = computed(() => form.questions.filter(isComplete).length);

const publishBlockers = computed<string[]>(() => {
    const blockers: string[] = [];

    if (form.questions.length < minQuestions) {
        blockers.push(t('editor.blocker_min', { min: minQuestions, total: form.questions.length }));
    }

    const incomplete = form.questions.length - completeCount.value;

    if (incomplete > 0) {
        blockers.push(t('editor.blocker_incomplete', { count: incomplete }));
    }

    return blockers;
});

const submit = (): void => {
    form.put(`/studio/quizzes/${props.quiz.ulid}`, { preserveScroll: true });
};
</script>

<template>
    <Head :title="t('studio.editing', { title: quiz.title })" />

    <main class="mx-auto max-w-3xl">
        <header class="mb-8 flex items-baseline justify-between gap-4">
            <h1 class="font-display text-3xl leading-tight">{{ t('editor.title') }}</h1>
            <Link href="/studio" class="text-sm underline">{{ t('studio.back_to_studio') }}</Link>
        </header>

        <form class="space-y-10" @submit.prevent="submit">
            <!-- Quiz fields (R3.2) -->
            <section class="space-y-6">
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
                        rows="2"
                        maxlength="500"
                        class="border-border-subtle mt-1 w-full rounded-lg border px-3 py-2"
                    />
                </div>

                <div class="flex flex-wrap items-end gap-6">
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
                    </div>
                </div>
            </section>

            <!-- Questions (R3.3) -->
            <section>
                <div class="mb-4 flex items-baseline justify-between gap-4">
                    <h2 class="label-eyebrow">{{ t('editor.questions') }}</h2>
                    <p class="text-text-muted text-xs">{{ t('editor.complete_count', { count: completeCount, total: form.questions.length }) }}</p>
                </div>

                <ol class="space-y-6">
                    <li
                        v-for="(question, index) in form.questions"
                        :key="question.id ?? `new-${index}`"
                        class="border-border-subtle rounded-lg border p-4"
                    >
                        <div class="mb-3 flex items-center justify-between gap-4">
                            <span class="text-text-muted text-xs font-medium">
                                {{ t('editor.question_number', { number: index + 1 }) }}
                                <span v-if="!isComplete(question)" class="text-text-muted">{{ t('editor.incomplete') }}</span>
                            </span>

                            <button type="button" class="text-danger-text text-xs underline" @click="removeQuestion(index)">
                                {{ t('editor.remove') }}
                            </button>
                        </div>

                        <input
                            v-model="question.prompt"
                            type="text"
                            maxlength="200"
                            :placeholder="t('editor.prompt_placeholder')"
                            class="border-border-subtle w-full rounded-lg border px-3 py-2"
                        />
                        <p v-if="form.errors[`questions.${index}.prompt` as keyof typeof form.errors]" class="text-danger-text mt-1 text-sm">
                            {{ form.errors[`questions.${index}.prompt` as keyof typeof form.errors] }}
                        </p>

                        <div class="mt-3 grid gap-2 sm:grid-cols-2">
                            <label v-for="optionIndex in [0, 1, 2, 3]" :key="optionIndex" class="flex items-center gap-2">
                                <!-- Picking the correct answer is a radio, so
                                     exactly one can be chosen. -->
                                <input
                                    v-model="question.correct_option_index"
                                    type="radio"
                                    :value="optionIndex"
                                    :name="`correct-${index}`"
                                    :aria-label="t('editor.option_correct', { number: optionIndex + 1 })"
                                />
                                <input
                                    v-model="question.options[optionIndex]"
                                    type="text"
                                    maxlength="80"
                                    :placeholder="t('editor.option_placeholder', { number: optionIndex + 1 })"
                                    class="border-border-subtle w-full rounded-lg border px-3 py-1.5"
                                />
                            </label>
                        </div>
                    </li>
                </ol>

                <button
                    type="button"
                    :disabled="form.questions.length >= maxQuestions"
                    class="border-border-subtle mt-4 rounded-lg border px-3 py-1.5 text-sm disabled:opacity-50"
                    @click="addQuestion"
                >
                    {{ t('editor.add_question') }}
                </button>
            </section>

            <!-- Advisory only: saving an incomplete draft is allowed (R3.4). -->
            <aside v-if="publishBlockers.length > 0" class="border-border-subtle bg-surface-soft text-text-muted rounded-lg border p-4 text-sm">
                <p class="font-medium">{{ t('editor.not_ready') }}</p>
                <ul class="mt-1 list-inside list-disc">
                    <li v-for="blocker in publishBlockers" :key="blocker">{{ blocker }}</li>
                </ul>
            </aside>

            <div class="flex items-center gap-4">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="bg-accent text-on-accent rounded-lg px-4 py-2 text-sm font-medium disabled:opacity-50"
                >
                    {{ t('editor.save') }}
                </button>

                <span v-if="form.recentlySuccessful" class="text-success-text text-sm">{{ t('editor.saved') }}</span>
            </div>
        </form>
    </main>
</template>
