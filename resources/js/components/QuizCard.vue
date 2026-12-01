<script setup lang="ts">
/**
 * R7.2 — title, creator name and avatar, question count, seconds
 * per question, upvotes, plays.
 *
 * That is the whole card, deliberately: no pass rate, no difficulty label
 * (§7 says there is none anywhere). Shared by Explore and the suggestions list.
 *
 * The title is serif and given room to be the largest thing in the card — on
 * a vocabulary site the words are what you are choosing between, so the
 * metadata stays quiet underneath.
 */
import { useI18n } from '@/composables/useI18n';
import { Link } from '@inertiajs/vue3';

defineProps<{
    quiz: {
        ulid: string;
        title: string;
        creator: { name: string; avatar_url: string | null };
        question_count: number;
        seconds_per_question: number;
        upvotes_count: number;
        runs_count: number;
    };
}>();

const { t } = useI18n();
</script>

<template>
    <Link
        :href="`/q/${quiz.ulid}`"
        class="group border-border-subtle bg-surface hover:border-border-strong flex h-full flex-col gap-4 rounded-xl border p-5 shadow-[var(--shadow-card)] transition-colors duration-150"
    >
        <h3 class="font-display group-hover:text-accent-text text-xl leading-snug">
            {{ quiz.title }}
        </h3>

        <div class="text-text-muted flex items-center gap-2 text-xs">
            <img v-if="quiz.creator.avatar_url" :src="quiz.creator.avatar_url" alt="" class="size-5 rounded-full" />
            <span v-else class="bg-surface-sunken size-5 rounded-full" />
            <span class="truncate">{{ quiz.creator.name }}</span>
        </div>

        <div class="text-text-muted mt-auto flex flex-wrap items-center gap-x-3 gap-y-2 text-xs">
            <!--
                One group, not three flex children with a separator between
                them. As separate children the row could wrap BETWEEN the
                separator and the text after it, leaving a line ending in a
                stranded "·" — which is exactly what it did at the card
                width used on the catalogue.
            -->
            <span class="whitespace-nowrap">
                {{ t('card.questions', { count: quiz.question_count }) }}
                <span aria-hidden="true" class="px-0.5">·</span>
                {{ t('card.seconds_each', { count: quiz.seconds_per_question }) }}
            </span>

            <span class="ms-auto flex items-center gap-3">
                <!--
                    The count is spoken as part of the translated phrase, not
                    as a bare number followed by a noun: "12 upvotes" in
                    English is "12 голосов" in Russian, and only one of those
                    can be built by concatenation.
                -->
                <span class="tabular-nums" :title="t('card.upvotes', { count: quiz.upvotes_count })">
                    <span aria-hidden="true">▲ {{ quiz.upvotes_count }}</span>
                    <span class="sr-only">{{ t('card.upvotes', { count: quiz.upvotes_count }) }}</span>
                </span>
                <span class="tabular-nums">{{ t('card.plays', { count: quiz.runs_count }) }}</span>
            </span>
        </div>
    </Link>
</template>
