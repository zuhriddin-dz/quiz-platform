<script setup lang="ts">
/**
 * The privacy policy. Google's OAuth consent screen requires a public URL for
 * it before an app can be published.
 *
 * Written from an audit of what the code actually does, not from a template.
 * Every claim here maps to something real:
 *
 *   - the four stored user fields        -> User::$fillable
 *   - "never shown to anyone"            -> User::$hidden + HandleInertiaRequests
 *   - the guest cookie and its lifetime  -> GuestToken
 *   - the OpenAI paragraph               -> SourceText + QuizGenerator
 *
 * A policy that drifts from the code is a false promise, so the specifics come
 * in as props rather than being typed into the markup.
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
        guest_cookie_years: number;
        guest_cookie_name: string;
        ai_enabled: boolean;
        ai_model: string;
    };
}>();
</script>

<template>
    <Head title="Privacy" />

    <main class="measure mx-auto py-10">
        <h1 class="font-display text-3xl leading-tight">Privacy</h1>
        <p class="text-text-muted mt-2 text-sm">Last updated {{ facts.updated }}.</p>

        <div class="mt-10 space-y-8 text-base">
            <section class="space-y-3">
                <h2 class="font-display text-xl">The short version</h2>
                <p>
                    {{ facts.app_name }} is a small quiz site. It stores what it needs to show you your own results and to show creators how their
                    quizzes are doing. There is no advertising, no analytics product, no tracking across other websites, and nothing is sold or shared
                    for marketing.
                </p>
                <p>You can play every published quiz without an account at all.</p>
            </section>

            <section class="space-y-3">
                <h2 class="font-display text-xl">If you sign in with Google</h2>
                <p>Signing in is the only account system here. Google gives us four things, and we store them:</p>
                <ul class="list-inside list-disc space-y-1 ps-1">
                    <li>your Google account identifier</li>
                    <li>your display name</li>
                    <li>your email address</li>
                    <li>a link to your Google profile picture</li>
                </ul>
                <p>Your name and picture are public: they appear on quizzes you create and in creator statistics for quizzes you play.</p>
                <p>
                    <strong class="font-semibold">Your email address is never shown to anyone</strong>, including other players and the creators of
                    quizzes you play. It is used only to identify your account between sign-ins. We do not send marketing email.
                </p>
                <p>
                    Your profile picture is loaded directly from Google's servers when a page displays it, so Google can see that the image was
                    requested.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="font-display text-xl">If you play without an account</h2>
                <p>
                    A random identifier is stored in a cookie called
                    <code class="bg-surface-sunken rounded px-1 py-0.5 text-sm">{{ facts.guest_cookie_name }}</code>, so that a quiz can tell one
                    anonymous player from another while counting plays. It contains no personal information, is encrypted, cannot be read by scripts
                    in your browser, and lasts about {{ facts.guest_cookie_years }} years unless you clear it.
                </p>
                <p>
                    Anonymous play is counted toward a quiz's totals, but it is not kept as a personal history and cannot be linked to you. If you
                    later sign in, earlier anonymous play is not transferred to your account.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="font-display text-xl">What playing records</h2>
                <p>
                    For each run of a quiz we store the questions in the order they were shown, which option was chosen for each, whether it was
                    right, how long it took, and the points it earned.
                </p>
                <p>
                    A quiz's creator can see per-question statistics, and the name and best score of each signed-in player. Anonymous players are
                    grouped together as one row.
                </p>
            </section>

            <section v-if="facts.ai_enabled" class="space-y-3">
                <h2 class="font-display text-xl">If you use AI quiz generation</h2>
                <p>
                    Creators can have questions drafted automatically. When you do, the description you type and the text of any file you attach are
                    sent to <strong class="font-semibold">OpenAI</strong> (the
                    <code class="bg-surface-sunken rounded px-1 py-0.5 text-sm">{{ facts.ai_model }}</code> model) so it can write the questions. Your
                    name, email and account identifier are not sent.
                </p>
                <p>
                    <strong class="font-semibold">Uploaded files are not stored.</strong> The file is read, reduced to plain text, used for that one
                    request and discarded. It is never written to disk here.
                </p>
                <p>
                    Once it reaches OpenAI, their handling applies. Do not upload anything confidential, and do not upload material you do not have
                    the right to use.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="font-display text-xl">Cookies</h2>
                <p>Three, all strictly necessary. There are no advertising or analytics cookies.</p>
                <ul class="list-inside list-disc space-y-1 ps-1">
                    <li>a session cookie, so the site knows you are signed in</li>
                    <li>a security token that protects forms from being submitted by other sites</li>
                    <li>the anonymous play identifier described above</li>
                </ul>
            </section>

            <section class="space-y-3">
                <h2 class="font-display text-xl">Who else is involved</h2>
                <ul class="list-inside list-disc space-y-1 ps-1">
                    <li><strong class="font-semibold">Google</strong> — sign-in, and serving your profile picture.</li>
                    <li><strong class="font-semibold">Railway</strong> — hosting and the database.</li>
                    <li>
                        <strong class="font-semibold">Bunny Fonts</strong> — the typefaces. It is used instead of Google Fonts specifically because it
                        does not log visitor IP addresses or set cookies.
                    </li>
                    <li v-if="facts.ai_enabled"><strong class="font-semibold">OpenAI</strong> — AI quiz generation, as described above.</li>
                </ul>
            </section>

            <section class="space-y-3">
                <h2 class="font-display text-xl">Deleting your data</h2>
                <p>Ask and your account and its play history will be deleted. Quizzes you published will be removed with it.</p>
                <p>
                    You can also revoke this site's access from your
                    <a
                        class="text-accent-text underline underline-offset-4"
                        href="https://myaccount.google.com/permissions"
                        rel="noreferrer"
                        target="_blank"
                        >Google account permissions</a
                    >
                    at any time. That stops future sign-ins; it does not by itself delete what is already stored here, so ask as well if you want it
                    gone.
                </p>
            </section>

            <section class="space-y-3">
                <h2 class="font-display text-xl">Contact</h2>
                <p v-if="facts.contact">
                    Questions, or a deletion request:
                    <a class="text-accent-text underline underline-offset-4" :href="`mailto:${facts.contact}`">{{ facts.contact }}</a>
                </p>
                <p v-else class="text-danger-text">No contact address is configured for this site yet.</p>
            </section>
        </div>
    </main>
</template>
