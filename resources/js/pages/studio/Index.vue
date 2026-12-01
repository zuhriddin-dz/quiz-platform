<script setup lang="ts">
/**
 * R3.1 — my quizzes, with status, visibility and the lifecycle actions.
 *
 * Every action is gated on the row's own `can` flags, which come straight from
 * QuizPolicy, so the UI never offers something the server would refuse.
 */
import EmptyState from '@/components/EmptyState.vue';
import StatusPill from '@/components/StatusPill.vue';
import QuizComposer from '@/components/studio/QuizComposer.vue';
import { useCopyLink } from '@/composables/useCopyLink';
import { useI18n } from '@/composables/useI18n';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineOptions({ layout: AppLayout });

type StudioQuiz = {
    ulid: string;
    title: string;
    status: 'draft' | 'published' | 'unpublished';
    status_label: string;
    is_listed: boolean;
    seconds_per_question: number;
    questions_count: number;
    runs_count: number;
    upvotes_count: number;
    published_at: string | null;
    can: {
        update: boolean;
        publish: boolean;
        unpublish: boolean;
        duplicate: boolean;
        delete: boolean;
        view_stats: boolean;
    };
    publish_blockers: string[];
};

defineProps<{
    quizzes: StudioQuiz[];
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

/* The word carries the meaning; the tone only reinforces it. There is no
 * warning tone in the system, so `unpublished` reads as quiet rather than
 * alarming — it is a deliberate act, not a problem. */
const statusTone = (status: StudioQuiz['status']): 'success' | 'neutral' | 'quiet' =>
    (({ draft: 'neutral', published: 'success', unpublished: 'quiet' }) as const)[status];

/* ---------------------------------------------------------------- publishing
 * R4.3 — Listed or Unlisted is chosen again on EVERY publish, including
 * republishing an unpublished quiz, so the dialog has no remembered default.
 */
/*
 * Sharing. Only published quizzes get this: a draft's link 404s for everyone
 * but its creator, so offering "Copy link" on one would hand out a dead URL.
 */
const { copied, failed, copy } = useCopyLink();
const { t } = useI18n();

const publishing = ref<StudioQuiz | null>(null);

const publishForm = useForm<{ is_listed: boolean | null }>({ is_listed: null });

/*
 * The server can reject a publish with a `publish` error that is not a form
 * field at all — R4.1's blockers, re-checked at submit in case the quiz changed
 * in another tab. `useForm` infers its error keys from the form shape, so
 * `publish` is not among them and needs a cast.
 *
 * The cast lives HERE, not in the template, and that is not a style
 * preference: `Record<string, string>` inside a template attribute makes
 * Prettier's Vue parser read `<string,` as an opening tag, so the next closing
 * tag looks unmatched and the whole file fails to parse. It took the CI lint
 * job down with "Unexpected closing tag p".
 */
const publishError = computed<string | null>(() => (publishForm.errors as Record<string, string | undefined>).publish ?? null);

const openPublishDialog = (quiz: StudioQuiz): void => {
    publishing.value = quiz;
    publishForm.reset();
    publishForm.clearErrors();
};

const confirmPublish = (): void => {
    if (!publishing.value) return;

    publishForm.post(`/studio/quizzes/${publishing.value.ulid}/publish`, {
        preserveScroll: true,
        onSuccess: () => {
            publishing.value = null;
        },
    });
};

/* ------------------------------------------------------------------- others */

const unpublish = (quiz: StudioQuiz): void => {
    if (!confirm(t('studio.confirm_unpublish', { title: quiz.title }))) {
        return;
    }

    router.post(`/studio/quizzes/${quiz.ulid}/unpublish`, {}, { preserveScroll: true });
};

const duplicate = (quiz: StudioQuiz): void => {
    router.post(`/studio/quizzes/${quiz.ulid}/duplicate`);
};

const destroy = (quiz: StudioQuiz): void => {
    // R4.6 — a hard delete, and only ever a draft, so there is nothing to
    // restore afterwards. Say so plainly.
    if (!confirm(t('studio.confirm_delete', { title: quiz.title }))) {
        return;
    }

    router.delete(`/studio/quizzes/${quiz.ulid}`, { preserveScroll: true });
};
</script>

<template>
    <Head :title="t('studio.title')" />

    <main>
        <header class="mb-8">
            <h1 class="font-display text-3xl leading-tight">{{ t('studio.title') }}</h1>
            <p class="text-text-muted mt-2">{{ t('studio.lead') }}</p>
        </header>

        <!--
            Two ways to start, side by side, with the AI one given the weight.

            This used to be two buttons in the header and a separate page
            behind one of them. A link is something you have to already know
            you want; a composer sitting open on the page you land on is the
            thing itself.
        -->
        <div class="mb-12 grid gap-6 lg:grid-cols-5">
            <QuizComposer v-if="generation.enabled" :generation="generation" class="lg:col-span-3" />

            <!-- Manual creation. Quieter on purpose, but never hidden: it is
                 the only path when the AI is switched off, and the only one
                 that gives a creator full control from the first keystroke. -->
            <section class="card flex flex-col p-6 sm:p-8" :class="generation.enabled ? 'lg:col-span-2' : 'lg:col-span-5'">
                <h2 class="font-display text-xl">{{ t('studio.blank_title') }}</h2>

                <p class="text-text-muted mt-2 text-sm">{{ t('studio.blank_body') }}</p>

                <Link href="/studio/quizzes/create" class="btn btn-secondary mt-6 self-start px-5 py-2.5">{{ t('studio.new_quiz') }}</Link>
            </section>
        </div>

        <h2 v-if="quizzes.length > 0" class="label-eyebrow mb-3">{{ t('studio.your_quizzes') }}</h2>

        <EmptyState v-if="quizzes.length === 0" :title="t('studio.empty_title')" :body="t('studio.empty_body')" />

        <ul v-else class="border-border-subtle divide-y rounded-lg border">
            <li v-for="quiz in quizzes" :key="quiz.ulid" class="p-4">
                <div class="flex items-start gap-4">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ quiz.title }}</p>

                        <p class="text-text-muted mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                            <StatusPill :tone="statusTone(quiz.status)">{{ quiz.status_label }}</StatusPill>

                            <!-- Visibility only means something once published. -->
                            <span v-if="quiz.status === 'published'">
                                {{ quiz.is_listed ? t('studio.listed') : t('studio.unlisted') }}
                            </span>

                            <span>{{ t('card.questions', { count: quiz.questions_count }) }}</span>
                            <span>{{ t('card.seconds_each', { count: quiz.seconds_per_question }) }}</span>
                            <span v-if="quiz.status !== 'draft'">{{ t('card.plays', { count: quiz.runs_count }) }}</span>
                            <span v-if="quiz.status !== 'draft'">{{ t('card.upvotes', { count: quiz.upvotes_count }) }}</span>
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center justify-end gap-3 text-sm" aria-live="polite">
                        <Link v-if="quiz.can.update" :href="`/studio/quizzes/${quiz.ulid}/edit`" class="font-medium underline">{{
                            t('studio.edit')
                        }}</Link>

                        <button
                            v-if="quiz.can.publish"
                            type="button"
                            :disabled="quiz.publish_blockers.length > 0"
                            class="disabled:text-text-muted font-medium underline disabled:cursor-not-allowed disabled:no-underline"
                            @click="openPublishDialog(quiz)"
                        >
                            {{ quiz.status === 'unpublished' ? t('studio.publish_again') : t('studio.publish') }}
                        </button>

                        <button v-if="quiz.can.unpublish" type="button" class="font-medium underline" @click="unpublish(quiz)">
                            {{ t('studio.unpublish') }}
                        </button>

                        <button v-if="quiz.can.duplicate" type="button" class="font-medium underline" @click="duplicate(quiz)">
                            {{ t('studio.duplicate') }}
                        </button>

                        <!-- Sharing. Published only: an unpublished quiz or a
                             draft 404s for everyone but its creator, so the
                             link would be dead the moment it was pasted.

                             The label carries the result, not a colour or an
                             icon alone, so the confirmation survives greyscale
                             and a screen reader. `aria-live` is on the row's
                             container rather than on the swapped text, because
                             a region that appears at the same moment as its
                             content is not reliably announced. -->
                        <button
                            v-if="quiz.status === 'published'"
                            type="button"
                            class="font-medium underline"
                            :class="failed === quiz.ulid ? 'text-danger-text' : copied === quiz.ulid ? 'text-success-text' : ''"
                            @click="copy(quiz.ulid)"
                        >
                            <span v-if="copied === quiz.ulid">{{ t('studio.link_copied') }}</span>
                            <span v-else-if="failed === quiz.ulid">{{ t('studio.copy_failed') }}</span>
                            <span v-else>{{ t('studio.copy_link') }}</span>
                        </button>

                        <!-- R9.5 — stays available after unpublishing. -->
                        <Link
                            v-if="quiz.can.view_stats && quiz.status !== 'draft'"
                            :href="`/studio/quizzes/${quiz.ulid}/stats`"
                            class="font-medium underline"
                        >
                            {{ t('studio.stats') }}
                        </Link>

                        <button v-if="quiz.can.delete" type="button" class="text-danger-text font-medium underline" @click="destroy(quiz)">
                            {{ t('studio.delete') }}
                        </button>
                    </div>
                </div>

                <!-- R4.1 — say why Publish is disabled rather than just
                     greying it out. -->
                <ul
                    v-if="quiz.publish_blockers.length > 0"
                    class="border-border-subtle bg-surface-soft text-text-muted mt-3 list-inside list-disc rounded-lg border p-3 text-xs"
                >
                    <li v-for="blocker in quiz.publish_blockers" :key="blocker">{{ blocker }}</li>
                </ul>
            </li>
        </ul>

        <!-- Publish dialog (R4.3) -->
        <div
            v-if="publishing"
            class="fixed inset-0 flex items-center justify-center bg-black/40 p-6"
            role="dialog"
            aria-modal="true"
            aria-labelledby="publish-title"
        >
            <div class="bg-surface w-full max-w-md rounded-lg p-6">
                <h2 id="publish-title" class="text-lg font-semibold">{{ t('studio.publish_title', { title: publishing.title }) }}</h2>

                <p class="text-text-muted mt-2 text-sm">{{ t('studio.publish_fixed') }}</p>

                <fieldset class="mt-5 space-y-3">
                    <legend class="text-sm font-medium">{{ t('studio.who_can_find') }}</legend>

                    <label class="flex items-start gap-2 text-sm">
                        <input v-model="publishForm.is_listed" type="radio" :value="true" class="mt-1" />
                        <span>
                            <span class="font-medium">{{ t('studio.listed') }}</span>
                            <span class="text-text-muted block">{{ t('studio.listed_hint') }}</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-2 text-sm">
                        <input v-model="publishForm.is_listed" type="radio" :value="false" class="mt-1" />
                        <span>
                            <span class="font-medium">{{ t('studio.unlisted') }}</span>
                            <span class="text-text-muted block">{{ t('studio.unlisted_hint') }}</span>
                        </span>
                    </label>
                </fieldset>

                <p v-if="publishForm.errors.is_listed" class="text-danger-text mt-2 text-sm">
                    {{ publishForm.errors.is_listed }}
                </p>

                <!-- Server-side publish validation, in case the quiz changed
                     in another tab since this page loaded. -->
                <p v-if="publishError" class="text-danger-text mt-2 text-sm">
                    {{ publishError }}
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" class="px-3 py-2 text-sm" @click="publishing = null">{{ t('studio.cancel') }}</button>

                    <button
                        type="button"
                        :disabled="publishForm.processing || publishForm.is_listed === null"
                        class="bg-accent text-on-accent rounded-lg px-4 py-2 text-sm font-medium disabled:opacity-50"
                        @click="confirmPublish"
                    >
                        {{ t('studio.publish') }}
                    </button>
                </div>
            </div>
        </div>
    </main>
</template>
