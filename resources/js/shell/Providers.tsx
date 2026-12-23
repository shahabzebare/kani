import { router, usePage } from '@inertiajs/react';
import { useEffect, type ReactNode } from 'react';

import { I18nProvider, localeInfo, useT } from '@/i18n';
import { ToastProvider, useToast } from '@/ui';

import { AppearanceProvider } from './appearance';

/** Shows toasts sent from PHP with Inertia::flash('toast', …), and says so when a page can't be reached. */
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

        return () => {
            stopFlash();
            stopError();
        };
    }, [t, toast]);

    return null;
}

/** Language, appearance and toasts for every page. The outermost layout, so it stays mounted between visits. */
export function Providers({ children }: { readonly children: ReactNode }): ReactNode {
    const { props } = usePage();
    const { lang, dir } = localeInfo[props.locale];

    useEffect(() => {
        document.documentElement.lang = lang;
        document.documentElement.dir = dir;
    }, [dir, lang]);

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
