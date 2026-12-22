export const locales = ['kmr-Arab', 'ckb', 'kmr', 'ar', 'en'] as const;

export type Locale = (typeof locales)[number];

export interface LocaleInfo {
    /** Value for the HTML lang attribute (BCP 47). */
    readonly lang: string;
    readonly dir: 'ltr' | 'rtl';
    /** The language's own name, in its own script. */
    readonly name: string;
}

export const localeInfo: Readonly<Record<Locale, LocaleInfo>> = {
    'kmr-Arab': { lang: 'ku-Arab', dir: 'rtl', name: 'بادینی' },
    ckb: { lang: 'ckb', dir: 'rtl', name: 'سۆرانی' },
    kmr: { lang: 'ku-Latn', dir: 'ltr', name: 'Kurmancî' },
    ar: { lang: 'ar', dir: 'rtl', name: 'العربية' },
    en: { lang: 'en', dir: 'ltr', name: 'English' },
};

export function isLocale(value: unknown): value is Locale {
    return locales.some((locale) => locale === value);
}
