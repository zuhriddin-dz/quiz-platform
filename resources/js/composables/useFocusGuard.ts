import { onBeforeUnmount, onMounted } from 'vue';

export function useFocusGuard(isArmed: () => boolean, onLost: () => void) {
    const handle = (): void => {
        if (document.visibilityState === 'hidden' && isArmed()) {
            onLost();
        }
    };

    onMounted(() => {
        document.addEventListener('visibilitychange', handle);
    });

    onBeforeUnmount(() => {
        document.removeEventListener('visibilitychange', handle);
    });
}
