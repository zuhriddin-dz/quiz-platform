/**
 * R14.1 — the interface in English, Russian and Uzbek.
 *
 * The dictionary for the ACTIVE language arrives as an Inertia prop
 * (`HandleInertiaRequests`), so text is translated in the first paint rather
 * than fetched and swapped in. Nothing here is bundled: adding a language adds
 * a PHP file, not a chunk of JavaScript.
 *
 * Deliberately not vue-i18n. The whole need is a dotted lookup, `:placeholder`
 * replacement and plural selection, all three of which have to agree exactly
 * with what Laravel does on the server — the error messages, the generator's
 * failures and the flash strings are translated there and rendered here, and
 * two libraries with two sets of plural rules would disagree the first time a
 * count ended in 2.
 */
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

/**
 * Which plural form a count takes.
 *
 * These mirror Laravel's own `MessageSelector`, because the same strings are
 * rendered on both sides.
 *
 *   en — two forms: one, and everything else.
 *   ru — THREE forms, which is the trap. 1, 21, 101 take the first; 2-4, 22-24
 *        take the second; 5-20, 25-30 and anything ending in 0 take the third.
 *   uz — one form. A noun after a number does not inflect ("5 ta savol"), so
 *        the file holds the same text twice and any index would do; returning
 *        0 says that on purpose rather than by accident.
 */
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

/**
 * Fills `:name` placeholders in one pass.
 *
 * One regex rather than a replace per key, because replacing them in sequence
 * makes the result depend on the order the keys happen to be in — and a value
 * that itself contains a colon word would then be rewritten by a later pass.
 * An unknown placeholder is left standing, which is visible in review; silently
 * deleting it would ship a sentence with a hole in it.
 */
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

    /**
     * `t('card.questions', { count: 5 })`.
     *
     * A `count` replacement also selects the plural form, which is the same
     * convention as Laravel's `trans_choice` and keeps call sites from having
     * to know whether a given string has forms in it.
     *
     * A key with no translation renders as the key itself. That is loud in
     * review and harmless in production — an empty element is neither.
     */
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
