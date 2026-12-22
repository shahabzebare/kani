import { router } from '@inertiajs/react';
import { createContext, use, useEffect, useMemo, useState, type ReactNode } from 'react';

import type { Locale } from '@/i18n';

import type { SharedProps, ShellStyle, Theme } from './types';

interface Appearance {
    readonly style: ShellStyle;
    readonly theme: Theme;
}

type AppearanceControl = Appearance & {
    /** Applies at once, then saves in the background. */
    readonly change: (choice: Partial<Appearance>) => void;
    /** Saves the language, then the server sends the page again in it. */
    readonly changeLocale: (locale: Locale) => void;
};

const AppearanceContext = createContext<AppearanceControl | null>(null);

interface AppearanceProviderProps {
    readonly saved: SharedProps['appearance'];
    readonly children: ReactNode;
}

export function AppearanceProvider({ saved, children }: AppearanceProviderProps): ReactNode {
    const [choice, setChoice] = useState<Partial<Appearance>>({});
    const { updateUrl } = saved;
    const style = choice.style ?? saved.style;
    const theme = choice.theme ?? saved.theme;

    useEffect(() => {
        document.documentElement.dataset['theme'] = theme;
    }, [theme]);

    const value = useMemo<AppearanceControl>(
        () => ({
            style,
            theme,
            change: (next) => {
                setChoice((current) => ({ ...current, ...next }));

                if (updateUrl !== null) {
                    router.put(updateUrl, next, { async: true, preserveScroll: true, preserveState: true, showProgress: false });
                }
            },
            changeLocale: (locale) => {
                if (updateUrl !== null) {
                    router.put(updateUrl, { locale }, { preserveScroll: true });
                }
            },
        }),
        [style, theme, updateUrl],
    );

    return <AppearanceContext value={value}>{children}</AppearanceContext>;
}

export function useAppearance(): AppearanceControl {
    const value = use(AppearanceContext);

    if (value === null) {
        throw new Error('Wrap the page in <Providers> before reading the appearance.');
    }

    return value;
}
