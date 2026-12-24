import { router, usePage } from '@inertiajs/react';
import { useEffect, type ReactNode } from 'react';

import { I18nProvider, localeInfo, useT } from '@/i18n';
import { ToastProvider, useToast } from '@/ui';

import { AppearanceProvider } from './appearance';

/** The words for an answer that is not a page. The person stays where they are and loses nothing they typed. */
function failure(status: number): 'expired' | 'too_many' | 'unavailable' | 'server' {
    switch (status) {
        case 419:
            return 'expired';
        case 429:
            return 'too_many';
        case 503:
            return 'unavailable';
        default:
            return 'server';
    }
}

/** Shows toasts sent from PHP with Inertia::flash('toast', …), and says so when something went wrong on the way. */
function VisitMessages(): ReactNode {
    const toast = useToast();
    const t = useT();

    useEffect(() => {
        const stopFlash = router.on('flash', (event) => {
            const { toast: text } = event.detail.flash;

            if (text !== undefined) {
                toast({ text });
            }
        });
        const stopError = router.on('networkError', (event) => {
            event.preventDefault();
            toast({ text: t('ui.network_error'), icon: 'warning' });
        });

        const stopFailure = router.on('httpException', (event) => {
            // While developing, Inertia shows Laravel's own report.
            if (!import.meta.env.DEV) {
                event.preventDefault();
                const kind = failure(event.detail.response.status);
                toast({ text: `${t(`error.${kind}_title`)}. ${t(`error.${kind}_text`)}`, icon: 'warning' });
            }
        });

        return () => {
            stopFlash();
            stopFailure();
            stopError();
        };
    }, [t, toast]);

    return null;
}

function remember(key: string, value: string): void {
    try {
        localStorage.setItem(key, value);
    } catch {
        // Some private windows refuse. The page then shows in the university's language.
    }
}

/** Language, appearance and toasts for every page. The outermost layout, so it stays mounted between visits. */
export function Providers({ children }: { readonly children: ReactNode }): ReactNode {
    const { props } = usePage();
    const { lang, dir } = localeInfo[props.locale];
    const { theme } = props.appearance;

    useEffect(() => {
        document.documentElement.lang = lang;
        document.documentElement.dir = dir;

        // For the page that shows without a connection (resources/views/offline.blade.php).
        remember('kani.lang', lang);
        remember('kani.theme', theme);
    }, [dir, lang, theme]);

    return (
        <I18nProvider locale={props.locale} timeZone={props.timeZone} timeZoneLabel={props.timeZoneLabel}>
            <AppearanceProvider saved={props.appearance}>
                <ToastProvider>
                    <VisitMessages />
                    {children}
                </ToastProvider>
            </AppearanceProvider>
        </I18nProvider>
    );
}
