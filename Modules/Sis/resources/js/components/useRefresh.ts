import { router } from '@inertiajs/react';
import { useEffect } from 'react';

const SECONDS = 5;

/** Loads the page again every few seconds while a sync runs, and not while nobody looks at it. */
export function useRefresh(isRunning: boolean): void {
    useEffect(() => {
        if (!isRunning) {
            return undefined;
        }

        const timer = setInterval(() => {
            if (!document.hidden) {
                router.visit(location.pathname + location.search, { preserveState: true, preserveScroll: true, replace: true, showProgress: false });
            }
        }, SECONDS * 1000);

        return () => {
            clearInterval(timer);
        };
    }, [isRunning]);
}
