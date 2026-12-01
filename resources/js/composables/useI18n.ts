import { usePage } from '@inertiajs/vue3';
import { computed, type ComputedRef } from 'vue';

export type LocaleOption = { code: string; label: string };

type Messages = { [key: string]: string | Messages };

type Shared = {
    locale: string;
    locales: LocaleOption[];
    messages: Messages;
};

export type Replacements = Record<string, string | number>;

const pluralIndex = (locale: string, count: number): number => {
    const n = Math.abs(Math.floor(count));

    if (locale === 'uz') {
        return 0;
    }

    if (locale === 'ru') {
        const ones = n % 10;
        const tens = n % 100;

        if (ones === 1 && tens !== 11) return 0;
        if (ones >= 2 && ones <= 4 && (tens < 12 || tens > 14)) return 1;

        return 2;
    }

    return n === 1 ? 0 : 1;
};

/** Picks a form out of `one|other`, clamped so a missing form cannot blank the line. */
const choose = (message: string, locale: string, count: number): string => {
    const forms = message.split('|');
    const index = Math.min(pluralIndex(locale, count), forms.length - 1);

    return forms[index] ?? forms[0] ?? message;
};

const fill = (message: string, replacements: Replacements): string =>
    message.replace(/:(\w+)/g, (match, name: string) => (name in replacements ? String(replacements[name]) : match));

export function useI18n(): {
    locale: ComputedRef<string>;
    locales: ComputedRef<LocaleOption[]>;
    t: (key: string, replacements?: Replacements) => string;
} {
    const page = usePage();

    const shared = computed<Shared | null>(() => (page.props.i18n as Shared | undefined) ?? null);

    const locale = computed<string>(() => shared.value?.locale ?? 'en');
    const locales = computed<LocaleOption[]>(() => shared.value?.locales ?? []);

    const t = (key: string, replacements: Replacements = {}): string => {
        let node: string | Messages | undefined = shared.value?.messages;

        for (const part of key.split('.')) {
            if (typeof node !== 'object' || node === null) {
                return key;
            }

            node = node[part];
        }

        if (typeof node !== 'string') {
            return key;
        }

        const message = typeof replacements.count === 'number' ? choose(node, locale.value, replacements.count) : node;

        return fill(message, replacements);
    };

    return { locale, locales, t };
}
