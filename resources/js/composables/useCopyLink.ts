import { ref } from 'vue';

export function useCopyLink(resetAfterMs = 2000) {
    /** The ULID of the quiz just copied, or null. */
    const copied = ref<string | null>(null);
    const failed = ref<string | null>(null);

    let timer: ReturnType<typeof setTimeout> | null = null;

    const flag = (which: 'copied' | 'failed', key: string): void => {
        if (timer !== null) clearTimeout(timer);

        copied.value = which === 'copied' ? key : null;
        failed.value = which === 'failed' ? key : null;

        timer = setTimeout(() => {
            copied.value = null;
            failed.value = null;
            timer = null;
        }, resetAfterMs);
    };

    /** Absolute, because the point is to paste it somewhere else entirely. */
    const linkFor = (ulid: string): string => `${window.location.origin}/q/${ulid}`;

    const copy = async (ulid: string): Promise<void> => {
        const url = linkFor(ulid);

        try {
            if (navigator.clipboard?.writeText) {
                await navigator.clipboard.writeText(url);
                flag('copied', ulid);

                return;
            }

            const field = document.createElement('textarea');
            field.value = url;
            field.setAttribute('readonly', '');
            field.style.position = 'fixed';
            field.style.opacity = '0';
            document.body.appendChild(field);
            field.select();

            const ok = document.execCommand('copy');
            document.body.removeChild(field);

            flag(ok ? 'copied' : 'failed', ulid);
        } catch {
            flag('failed', ulid);
        }
    };

    return { copied, failed, copy, linkFor };
}
