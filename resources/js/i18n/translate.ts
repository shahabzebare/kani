import { number } from './format';
import { localeInfo, type Locale } from './locales';
import type { Messages } from './messages';

export type MessageParams = Readonly<Record<string, string | number>>;

export interface Translate<Key extends string> {
    /** Translates a key, filling `:name` placeholders. */
    (key: Key, params?: MessageParams): string;
    /** Picks the plural form for `count`, which also fills `:count`, grouped as in 5,000. */
    plural: (key: Key, count: number, params?: MessageParams) => string;
}

/**
 * The position of the plural form inside a `one|other` message. Matches Laravel's
 * trans_choice order, so PHP and the browser can share one file. Arabic has six forms:
 * zero, one, two, few, many, other.
 */
export function pluralIndex(locale: Locale, count: number): number {
    if (locale !== 'ar') {
        return count === 1 ? 0 : 1;
    }

    if (count >= 0 && count <= 2 && Number.isInteger(count)) {
        return count;
    }

    const lastTwo = count % 100;

    if (lastTwo >= 3 && lastTwo <= 10) {
        return 3;
    }

    return lastTwo >= 11 ? 4 : 5;
}

const rightToLeft = /\p{Script=Arabic}/u;

/**
 * Keeps Latin course codes and file names from reordering right-to-left sentences, and Kurdish and Arabic names from
 * reordering English and Kurmanji ones. The browser finds the direction of
 * the value by its first letter, but it doesn't look inside parts that are isolated already. Such a value is a text of
 * this language, for example a date, so its direction is known.
 */
function isolate(value: string | number, locale: Locale): string {
    if (typeof value !== 'string' || (localeInfo[locale].dir === 'ltr' && !rightToLeft.test(value))) {
        return String(value);
    }

    return isolated(value);
}

function isolated(text: string): string {
    return `${text.includes('\u2068') ? '\u2067' : '\u2068'}${text}\u2069`;
}

/** Puts facts on one line, "Avin Saeed · Fall 2026", in the right order in both directions. Leaves out what is missing. */
export function joinFacts(facts: readonly (string | null | undefined)[]): string {
    const known = facts.filter((fact): fact is string => fact !== null && fact !== undefined && fact !== '');

    return (known.some((fact) => rightToLeft.test(fact)) ? known.map(isolated) : known).join(' · ');
}

function fill(message: string, locale: Locale, params: MessageParams): string {
    return message.replace(/:([a-z][a-zA-Z_]*)/g, (placeholder, name: string) => {
        const value = params[name];

        return value === undefined ? placeholder : isolate(value, locale);
    });
}

export function createTranslate(locale: Locale, messages: Messages): Translate<string> {
    const translate = (key: string, params: MessageParams = {}): string => fill(messages[key] ?? key, locale, params);

    const plural = (key: string, count: number, params: MessageParams = {}): string => {
        const forms = (messages[key] ?? key).split('|');
        const form = forms[pluralIndex(locale, count)] ?? forms.at(-1) ?? key;

        return fill(form, locale, { ...params, count: number(count) });
    };

    return Object.assign(translate, { plural });
}
