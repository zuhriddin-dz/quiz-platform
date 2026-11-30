import { ref } from 'vue';

/**
 * Copy a quiz's public link to the clipboard, with a confirmation the caller
 * can render.
 *
 * Three things this handles that `navigator.clipboard.writeText` alone does
 * not:
 *
 *  1. **It can be absent.** The Clipboard API requires a secure context, so it
 *     is undefined over plain http — which includes a LAN address like
 *     `http://192.168.1.5:8000`, the exact setup someone uses to test on their
 *     phone. The fallback is the old `execCommand` path, deprecated but still
 *     implemented everywhere.
 *
 *  2. **It can reject.** Permission can be refused, or the document can not be
 *     focused. A silent failure here is worse than most: the creator walks away
 *     believing they have a link on their clipboard and pastes something else.
 *
 *  3. **The confirmation has to clear itself**, and the timer has to be
 *     cancelled if it is pressed again, or two overlapping timeouts fight over
 *     the same flag.
 */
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

            // Insecure context: no Clipboard API. A hidden-but-rendered
            // textarea is the only thing `execCommand` can select from.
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
