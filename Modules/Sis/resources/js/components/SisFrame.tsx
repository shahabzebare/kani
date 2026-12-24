import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { PageHeader, Stack, TabNav } from '@/ui';

import { useSisT } from './words';

interface SisFrameProps {
    readonly tab: 'overview' | 'problems' | 'connection';
    /** Only for people who may set the connection up. */
    readonly canConfigure: boolean;
    readonly meta?: ReactNode;
    readonly actions?: ReactNode;
    readonly children: ReactNode;
}

/** The title and tabs around the student system pages. */
export function SisFrame({ tab, canConfigure, meta, actions, children }: SisFrameProps): ReactNode {
    const t = useSisT();

    return (
        <Stack>
            <Head title={t('sis.title')} />
            <PageHeader title={t('sis.title')} meta={meta} actions={actions} />
            <TabNav
                label={t('sis.title')}
                current={tab}
                items={[
                    { key: 'overview', label: t('sis.tab.overview'), href: '/admin/student-system' },
                    { key: 'problems', label: t('sis.tab.problems'), href: '/admin/student-system/problems' },
                    ...(canConfigure ? [{ key: 'connection', label: t('sis.tab.connection'), href: '/admin/student-system/connection' }] : []),
                ]}
            />
            {children}
        </Stack>
    );
}
