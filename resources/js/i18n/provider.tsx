import { createContext, use, useMemo, type ReactNode } from 'react';

import type shared from '../../../lang/en.json';
import { createFormat, type Format } from './format';
import { localeInfo, type Locale, type LocaleInfo } from './locales';
import { messagesFor } from './messages';
import { createTranslate, type Translate } from './translate';

export type SharedKey = keyof typeof shared;

interface I18n {
    readonly locale: Locale;
    readonly info: LocaleInfo;
    readonly t: Translate<string>;
    readonly format: Format;
}

const I18nContext = createContext<I18n | null>(null);

interface I18nProviderProps {
    readonly locale: Locale;
    readonly timeZone: string;
    /** Null when the times are in the university's own zone. */
    readonly timeZoneLabel?: string | null;
    readonly children: ReactNode;
}

/** The messages for `locale` must be loaded first; the page resolver does that. */
export function I18nProvider({ locale, timeZone, timeZoneLabel = null, children }: I18nProviderProps): ReactNode {
    const messages = messagesFor(locale);

    const value = useMemo<I18n>(() => {
        const t = createTranslate(locale, messages);

        return { locale, info: localeInfo[locale], t, format: createFormat(t, timeZone, timeZoneLabel) };
    }, [locale, messages, timeZone, timeZoneLabel]);

    return <I18nContext value={value}>{children}</I18nContext>;
}

function useI18n(): I18n {
    const value = use(I18nContext);

    if (value === null) {
        throw new Error('Wrap the page in <I18nProvider> before using translations.');
    }

    return value;
}

/** Shared strings from lang/{locale}.json. */
export function useT(): Translate<SharedKey> {
    return useI18n().t;
}

/**
 * Shared strings plus one module's own strings:
 * `useModuleT<typeof import('../../lang/en.json')>()`.
 */
export function useModuleT<ModuleMessages extends object>(): Translate<SharedKey | Extract<keyof ModuleMessages, string>> {
    return useI18n().t;
}

export function useFormat(): Format {
    return useI18n().format;
}

export function useLocale(): { readonly locale: Locale } & LocaleInfo {
    const { locale, info } = useI18n();

    return { locale, ...info };
}
