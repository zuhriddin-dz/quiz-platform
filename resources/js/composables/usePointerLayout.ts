import { onBeforeUnmount, onMounted, ref } from 'vue';

const QUERY = '(hover: hover) and (pointer: fine)';

export function usePointerLayout() {
    const hasKeyboardLayout = ref(false);

    let media: MediaQueryList | null = null;

    const sync = (event?: MediaQueryListEvent): void => {
        hasKeyboardLayout.value = event ? event.matches : (media?.matches ?? false);
    };

    onMounted(() => {
        // Guard for SSR and for very old browsers.
        if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
            return;
        }

        media = window.matchMedia(QUERY);
        sync();

        media.addEventListener('change', sync);
    });

    onBeforeUnmount(() => {
        media?.removeEventListener('change', sync);
    });

    return { hasKeyboardLayout };
}
