<script setup lang="ts">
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
            <span class="whitespace-nowrap">
                {{ t('card.questions', { count: quiz.question_count }) }}
                <span aria-hidden="true" class="px-0.5">·</span>
                {{ t('card.seconds_each', { count: quiz.seconds_per_question }) }}
            </span>

            <span class="ms-auto flex items-center gap-3">
                <span class="tabular-nums" :title="t('card.upvotes', { count: quiz.upvotes_count })">
                    <span aria-hidden="true">▲ {{ quiz.upvotes_count }}</span>
                    <span class="sr-only">{{ t('card.upvotes', { count: quiz.upvotes_count }) }}</span>
                </span>
                <span class="tabular-nums">{{ t('card.plays', { count: quiz.runs_count }) }}</span>
            </span>
        </div>
    </Link>
</template>
