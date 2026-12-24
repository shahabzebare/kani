import type { ReactNode } from 'react';

import { AppLink, Badge, DataTable, PageHeader, Stack } from '@/ui';

import { useAssignmentT } from '../components/words';

/** LateRulesPlaceData on the server. */
interface Place {
    /** Null for the whole university. */
    readonly unit: string | null;
    readonly depth: number;
    readonly hasRules: boolean;
    readonly url: string;
}

export default function LateRulesIndex({ places }: { readonly places: readonly Place[] }): ReactNode {
    const t = useAssignmentT();

    return (
        <Stack>
            <PageHeader title={t('assignments.late.title')} meta={t('assignments.late.about')} />
            <DataTable
                cards
                caption={t('assignments.late.title')}
                rows={places}
                rowKey={({ url }) => url}
                columns={[
                    {
                        key: 'place',
                        header: t('assignments.late.place'),
                        cell: ({ unit, depth, url }) => (
                            <span className="k-indent" data-depth={depth}>
                                <AppLink href={url}>{unit ?? t('assignments.late.university')}</AppLink>
                            </span>
                        ),
                    },
                    {
                        key: 'rules',
                        header: t('assignments.late.rules'),
                        cell: ({ hasRules, depth }) =>
                            hasRules ? <Badge tone="info">{t('assignments.late.own')}</Badge> : t(depth === 0 ? 'assignments.late.none' : 'assignments.late.as_above'),
                    },
                ]}
            />
        </Stack>
    );
}
