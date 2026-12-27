import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Card, DataTable, Details, EmptyState, Pagination } from '@/ui';

import { DaysSelect } from '../components/DaysSelect';
import { listUrl } from '../components/listUrl';
import { Meaning } from '../components/Meaning';
import { personColumns } from '../components/personColumns';
import type { Pages, Person, UnitReportProps } from '../components/types';
import { UnitFrame } from '../components/UnitFrame';
import { useReportsT } from '../components/words';

type UnitInactiveProps = UnitReportProps & {
    readonly days: number;
    /** `courses` is how many running courses the student has here. */
    readonly rows: readonly { readonly person: Person; readonly lastActiveAt: string | null; readonly courses: number }[];
    readonly pages: Pages;
};

const path = '/admin/reports/inactive';

export default function UnitInactive({ reports, units, unit, days, rows, pages }: UnitInactiveProps): ReactNode {
    const t = useReportsT();
    const { deadline, number } = useFormat();

    const show = (changes: { readonly unit?: number | null; readonly days?: number }): void => {
        router.visit(listUrl(path, { unit, days, ...changes }), { preserveState: true, preserveScroll: true });
    };

    return (
        <UnitFrame
            kind="inactive"
            title={t('reports.inactive.title')}
            reports={reports}
            units={units}
            unit={unit}
            exportUrl={listUrl(`${path}/export`, { unit, days })}
            onUnit={(value) => {
                show({ unit: value });
            }}
            filters={
                <DaysSelect
                    value={days}
                    onChange={(value) => {
                        show({ days: value });
                    }}
                />
            }
        >
            <Meaning>
                {t('reports.inactive.meaning', { days: number(days) })} {t('reports.inactive.unit_meaning')}
            </Meaning>
            {pages.total === 0 ? (
                <EmptyState title={t('reports.inactive.none')}>{t('reports.inactive.none_text')}</EmptyState>
            ) : (
                <>
                    <Card title={t('reports.summary')}>
                        <Details items={[{ key: 'count', label: t('reports.students'), value: number(pages.total) }]} />
                    </Card>
                    <DataTable
                        cards
                        caption={t('reports.inactive.title')}
                        rows={rows}
                        rowKey={({ person }) => person.id}
                        columns={[
                            ...personColumns(t, rows),
                            { key: 'last', header: t('reports.inactive.last'), cell: ({ lastActiveAt }) => (lastActiveAt === null ? t('reports.inactive.never') : deadline(lastActiveAt)) },
                            { key: 'courses', header: t('reports.inactive.courses'), kind: 'number', cell: ({ courses }) => number(courses) },
                        ]}
                    />
                </>
            )}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(path, { unit, days, page })} /> : null}
        </UnitFrame>
    );
}
