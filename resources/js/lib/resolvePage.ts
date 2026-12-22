import type { ResolvedComponent } from '@inertiajs/react';

import { isLocale, loadMessages, type Locale, type Messages } from '@/i18n';

type Loaders<Module> = Readonly<Record<string, () => Promise<Module>>>;

/** Each page and each message file becomes its own download. */
const pages: Loaders<{ readonly default: ResolvedComponent }> = import.meta.glob<{ readonly default: ResolvedComponent }>([
    '../pages/**/*.tsx',
    '../../../Modules/*/resources/js/pages/**/*.tsx',
]);
const messages: Loaders<Messages> = import.meta.glob<Messages>(['../../../lang/*.json', '../../../Modules/*/lang/*.json'], {
    import: 'default',
});

interface PageAddress {
    readonly module: string | null;
    readonly path: string;
}

/** "Courses::Index" is Modules/Courses/resources/js/pages/Index.tsx; "Welcome" is resources/js/pages/Welcome.tsx. */
export function pageAddress(name: string): PageAddress {
    const [first = '', second] = name.split('::');

    return second === undefined
        ? { module: null, path: `../pages/${first}.tsx` }
        : { module: first, path: `../../../Modules/${first}/resources/js/pages/${second}.tsx` };
}

async function loadScope(locale: Locale, module: string | null): Promise<void> {
    const folder = module === null ? '../../../lang' : `../../../Modules/${module}/lang`;
    const loader = messages[`${folder}/${locale}.json`];

    if (loader !== undefined) {
        await loadMessages(locale, module ?? 'shared', loader);
    }
}

/** Gets the page and its words at the same time, so nothing waits in line. */
export async function resolvePage(name: string, locale: unknown): Promise<ResolvedComponent> {
    const { module, path } = pageAddress(name);
    const loader = pages[path];

    if (loader === undefined) {
        throw new Error(`There is no page file at ${path} for the Inertia page "${name}".`);
    }

    const language: Locale = isLocale(locale) ? locale : 'en';
    const [page] = await Promise.all([loader(), loadScope(language, null), module === null ? undefined : loadScope(language, module)]);

    return page.default;
}
