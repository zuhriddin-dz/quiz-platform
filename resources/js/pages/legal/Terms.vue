<script setup lang="ts">
/**
 * Terms of service. Google's OAuth consent screen asks for a public URL.
 *
 * Deliberately short and specific. The rules that matter here are the ones the
 * product actually enforces — published quizzes are permanently immutable, and
 * AI drafts are the creator's responsibility — rather than imported boilerplate
 * about jurisdictions and arbitration that nobody here would act on.
 */
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';

defineOptions({ layout: AppLayout });

defineProps<{
    facts: {
        app_name: string;
        site: string;
        contact: string;
        updated: string;
    };
}>();
</script>

<template>
    <Head title="Terms" />

    <main class="measure mx-auto py-10">
        <h1 class="font-display text-3xl leading-tight">Terms</h1>
        <p class="text-text-muted mt-2 text-sm">Last updated {{ facts.updated }}.</p>

        <div class="mt-10 space-y-8 text-base">
            <section class="space-y-3">
                <h2 class="font-display text-xl">What this is</h2>
                <p>
                    {{ facts.app_name }} is a small quiz site, offered as it is and free of charge. It is run by one person, not a company. It may
                    change or stop working, and there is no uptime promise behind it — please do not rely on it for anything that matters.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="font-display text-xl">Your account</h2>
                <p>
                    Signing in requires a Google account, and you are responsible for what happens under yours. An account may be removed if it is
                    used to publish content that breaks the rules below.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="font-display text-xl">Quizzes you create</h2>
                <p>You keep ownership of what you write. By publishing it, you allow it to be shown and played on this site.</p>
                <p>
                    Do not publish anything that is unlawful, hateful, harassing, sexual, or that you do not have the right to use. Do not publish
                    other people's personal information.
                </p>
                <p>
                    <strong class="font-semibold">Publishing is permanent.</strong> Once a quiz is published, its questions, options and timer are
                    frozen and cannot be edited — that is deliberate, so a score always refers to the quiz as it was played. You can unpublish it so
                    nobody can start a new run, or duplicate it as a draft and change the copy. Only an unpublished draft can be deleted.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="font-display text-xl">AI-generated questions</h2>
                <p>
                    Where AI drafting is available, it produces a <em>draft</em> for you to review. Nothing is published automatically. Generated
                    questions can be wrong, misleading, or subtly incorrect in ways that read fluently — check them before you publish, because once
                    published they are yours and they are frozen.
                </p>
                <p>Only upload source material you have the right to use.</p>
            </section>

            <section class="space-y-3">
                <h2 class="font-display text-xl">Scores</h2>
                <p>
                    Answers are checked by the server, so a wrong answer cannot be recorded as right. Timings, however, are reported by your browser,
                    which means scores are self-reported and a modified client could inflate them. Treat the numbers as a bit of fun rather than a
                    competitive record.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="font-display text-xl">Fair use</h2>
                <p>Do not attempt to break, overload or automate against the site. Rate limits apply and may change without notice.</p>
            </section>

            <section class="space-y-3">
                <h2 class="font-display text-xl">Contact</h2>
                <p v-if="facts.contact">
                    <a class="text-accent-text underline underline-offset-4" :href="`mailto:${facts.contact}`">{{ facts.contact }}</a>
                </p>
                <p v-else class="text-danger-text">No contact address is configured for this site yet.</p>
            </section>
        </div>
    </main>
</template>
