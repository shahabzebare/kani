import { router } from '@inertiajs/react';
import { useEffect, type ReactNode } from 'react';

import { Alert, Button } from '@/ui';

import type { Gradebook } from './types';
import { gradesUrl } from './urls';
import { useGradesT } from './words';

interface TotalsStatusProps {
    readonly courseId: number;
    readonly gradebook: Pick<Gradebook, 'isUpdating' | 'hasFailed'>;
    readonly canEdit: boolean;
    /** The props to load again until the totals are ready. */
    readonly only: readonly string[];
}

const firstWait = 1500;
const longestWait = 15_000;

/** Totals are calculated in the background after a change of the setup. Says so, and brings them when they are ready. */
export function TotalsStatus({ courseId, gradebook: { isUpdating, hasFailed }, canEdit, only }: TotalsStatusProps): ReactNode {
    const t = useGradesT();
    const names = only.join();

    useEffect(() => {
        if (!isUpdating) {
            return undefined;
        }

        let wait = firstWait;
        let timer = setTimeout(ask, wait);

        // Asks less and less often: a page left open overnight must not keep the server busy.
        function ask(): void {
            router.reload({ only: names.split(',') });
            wait = Math.min(longestWait, wait * 1.5);
            timer = setTimeout(ask, wait);
        }

        return () => {
            clearTimeout(timer);
        };
    }, [isUpdating, names]);

    if (hasFailed) {
        return (
            <Alert tone="danger" title={t('grades.totals_failed')}>
                {canEdit ? (
                    <Button
                        size="sm"
                        onClick={() => {
                            router.post(gradesUrl(courseId, '/retry'), {}, { preserveScroll: true });
                        }}
                    >
                        {t('grades.try_again')}
                    </Button>
                ) : undefined}
            </Alert>
        );
    }

    return isUpdating ? <Alert icon="clock" title={t('grades.updating')} /> : null;
}
