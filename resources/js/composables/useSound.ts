import { readonly, ref } from 'vue';

const STORAGE_KEY = 'quiz.muted';

const SOURCES = {
    win: '/sounds/win.wav',
    fail: '/sounds/fail.wav',
} as const;

type Slot = keyof typeof SOURCES;

function readMuted(): boolean {
    try {
        return localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

function writeMuted(value: boolean): void {
    try {
        localStorage.setItem(STORAGE_KEY, value ? '1' : '0');
    } catch {
        // Nothing to do: the toggle still works for this session.
    }
}

const muted = ref(readMuted());

/** Created lazily, so a page that never plays a sound never fetches one. */
const elements = new Map<Slot, HTMLAudioElement>();

function element(slot: Slot): HTMLAudioElement | null {
    if (typeof Audio === 'undefined') return null;

    if (!elements.has(slot)) {
        const audio = new Audio(SOURCES[slot]);

        audio.preload = 'none';

        audio.volume = 0.6;

        elements.set(slot, audio);
    }

    return elements.get(slot) ?? null;
}

function play(slot: Slot): void {
    if (muted.value) return;

    const audio = element(slot);

    if (!audio) return;

    try {
        audio.currentTime = 0;

        void audio.play().catch(() => undefined);
    } catch {
        // Some browsers throw synchronously on currentTime before load.
    }
}

function stop(slot: Slot): void {
    const audio = elements.get(slot);

    if (!audio) return;

    try {
        audio.pause();
        audio.currentTime = 0;
    } catch {
        // Ignore.
    }
}

export function useSound() {
    const setMuted = (value: boolean): void => {
        muted.value = value;
        writeMuted(value);

        if (value) {
            stop('win');
            stop('fail');
        }
    };

    return {
        muted: readonly(muted),
        toggleMuted: () => setMuted(!muted.value),
        setMuted,

        playWin: () => play('win'),
        playFail: () => play('fail'),
    };
}
