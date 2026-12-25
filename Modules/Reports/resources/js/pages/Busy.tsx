import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { ButtonLink, EmptyState } from '@/ui';

import { useReportsT } from '../components/words';

/** Another report over many courses is being read. The server lets only one at a time do that. */
export default function Busy(): ReactNode {
    const t = useReportsT();
    const { url } = usePage();

    return (
        <>
            <Head title={t('reports.busy.title')} />
            <EmptyState
                heading="h1"
                title={t('reports.busy.title')}
                actions={
                    <ButtonLink variant="primary" href={url} prefetch={false}>
                        {t('reports.busy.again')}
                    </ButtonLink>
                }
            >
                {t('reports.busy.text')}
            </EmptyState>
        </>
    );
}
