<script setup lang="ts">
/**
 * R7.7 — logo and search on the left; Creator Studio and the avatar menu on
 * the right, or "Sign in with Google" for guests.
 *
 * R7.8 — Creator Studio is a sign-in prompt for guests, not a hidden link:
 * they should be able to see that creating quizzes exists.
 *
 * R14.1 — the language switcher sits here, outside the avatar menu, so it is
 * reachable by the guest who most needs it.
 */
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';
import { useI18n } from '@/composables/useI18n';
import { Link, router, usePage } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{ search?: string | null }>();

const page = usePage();
const user = () => page.props.auth?.user ?? null;
const { t } = useI18n();

const term = ref(props.search ?? '');
const menuOpen = ref(false);
const menuRoot = ref<HTMLElement | null>(null);

watch(
    () => props.search,
    (value) => {
        term.value = value ?? '';
    },
);

const submit = (): void => {
    router.get('/', term.value.trim() === '' ? {} : { q: term.value.trim() }, {
        preserveState: false,
    });
};

/* A menu that cannot be dismissed by clicking away or pressing Escape is a
   trap on touch, where there is no other obvious way out. */
const onDocumentClick = (event: MouseEvent): void => {
    if (menuOpen.value && !menuRoot.value?.contains(event.target as Node)) {
        menuOpen.value = false;
    }
};

const onKeydown = (event: KeyboardEvent): void => {
    if (event.key === 'Escape') menuOpen.value = false;
};

onMounted(() => {
    document.addEventListener('click', onDocumentClick);
    document.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
    document.removeEventListener('click', onDocumentClick);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <header class="border-border-subtle bg-bg/85 border-b backdrop-blur-sm">
        <div class="mx-auto flex max-w-7xl items-center gap-5 px-6 py-3.5">
            <!-- The wordmark is serif, like the quiz titles and prompts: the
                 one place the identity is stated outright. -->
            <Link href="/" class="font-display shrink-0 text-xl leading-none tracking-tight" :aria-label="t('nav.home_aria')">
                Quiz<span class="text-accent-text">.</span>
            </Link>

            <form class="min-w-0 flex-1" role="search" @submit.prevent="submit">
                <label for="search" class="sr-only">{{ t('nav.search') }}</label>
                <input
                    id="search"
                    v-model="term"
                    type="search"
                    :placeholder="t('nav.search')"
                    maxlength="80"
                    class="border-border-subtle bg-surface placeholder:text-text-muted focus:border-border-strong w-full max-w-sm rounded-lg border px-3.5 py-2 text-sm"
                />
            </form>

            <nav class="flex shrink-0 items-center gap-4 text-sm">
                <LanguageSwitcher />

                <template v-if="user()">
                    <Link href="/studio" class="hover:text-accent-text hidden font-medium sm:block">{{ t('nav.studio') }}</Link>

                    <div ref="menuRoot" class="relative">
                        <button
                            type="button"
                            class="flex items-center rounded-full"
                            :aria-expanded="menuOpen"
                            aria-haspopup="menu"
                            :aria-label="t('nav.account_menu', { name: user()!.name })"
                            @click="menuOpen = !menuOpen"
                        >
                            <img v-if="user()?.avatar_url" :src="user()!.avatar_url!" alt="" class="ring-border-subtle size-8 rounded-full ring-1" />
                            <span v-else class="bg-surface-sunken ring-border-subtle size-8 rounded-full ring-1" />
                        </button>

                        <div
                            v-if="menuOpen"
                            role="menu"
                            class="border-border-subtle bg-surface absolute right-0 z-20 mt-2 w-48 overflow-hidden rounded-xl border py-1 shadow-[var(--shadow-card)]"
                        >
                            <p class="text-text-muted truncate px-3.5 py-2 text-xs">
                                {{ user()!.name }}
                            </p>

                            <Link href="/plays" role="menuitem" class="hover:bg-surface-soft block px-3.5 py-2">{{ t('nav.my_plays') }}</Link>

                            <Link href="/studio" role="menuitem" class="hover:bg-surface-soft block px-3.5 py-2 sm:hidden">{{
                                t('nav.studio')
                            }}</Link>

                            <!-- POST, so a link cannot sign someone out. -->
                            <form method="POST" action="/logout">
                                <button type="submit" role="menuitem" class="hover:bg-surface-soft block w-full px-3.5 py-2 text-left">
                                    {{ t('nav.sign_out') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </template>

                <template v-else>
                    <!-- R7.8 — visible to guests, and a sign-in prompt. -->
                    <a href="/auth/google/redirect" class="text-text-muted hover:text-accent-text hidden font-medium sm:block">{{
                        t('nav.studio')
                    }}</a>

                    <a
                        href="/auth/google/redirect"
                        class="bg-accent text-on-accent hover:bg-accent-hover rounded-lg px-3.5 py-2 font-medium transition-colors"
                    >
                        {{ t('nav.sign_in') }}
                    </a>
                </template>
            </nav>
        </div>
    </header>
</template>
