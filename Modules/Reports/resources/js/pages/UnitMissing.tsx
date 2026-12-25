import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { DataTable, EmptyState, Pagination } from '@/ui';

import { courseColumns, type CourseRow } from '../components/courseColumns';
import { listUrl } from '../components/listUrl';
import { Meaning } from '../components/Meaning';
import type { Pages, Term, UnitReportProps } from '../components/types';
import { TermSelect, UnitFrame } from '../components/UnitFrame';
import { useReportsT } from '../components/words';

type UnitMissingProps = UnitReportProps & {
    readonly terms: readonly Term[];
    readonly term: number;
    readonly calculatedAt: string;
    /** CourseMissingData */
    readonly rows: readonly (CourseRow & {
        readonly students: number;
        readonly activities: number;
        readonly expected: number;
        readonly missing: number;
        readonly behind: number;
    })[];
    readonly pages: Pages;
};

const path = '/admin/reports/missing';

export default function UnitMissing({ reports, units, unit, terms, term, calculatedAt, rows, pages }: UnitMissingProps): ReactNode {
    const t = useReportsT();
    const { deadline, number, percent } = useFormat();

    const show = (changes: { readonly unit?: number | null; readonly term?: number }): void => {
        router.visit(listUrl(path, { unit, term, ...changes }), { preserveState: true, preserveScroll: true });
    };

    return (
        <UnitFrame
            kind="missing"
            title={t('reports.missing.title')}
            reports={reports}
            units={units}
            unit={unit}
            exportUrl={listUrl(`${path}/export`, { unit, term })}
            onUnit={(value) => {
                show({ unit: value });
            }}
            filters={
                <TermSelect
                    terms={terms}
                    value={term}
                    onChange={(value) => {
                        show({ term: value });
                    }}
                />
            }
        >
            <Meaning>
                {t('reports.missing.meaning')} {t('reports.calculated', { time: deadline(calculatedAt) })}
            </Meaning>
            {rows.length === 0 ? (
                <EmptyState title={t('reports.no_courses')}>{t('reports.no_courses_text')}</EmptyState>
            ) : (
                <DataTable
                    cards
                    caption={t('reports.missing.title')}
                    rows={rows}
                    rowKey={({ id }) => id}
                    columns={[
                        ...courseColumns<(typeof rows)[number]>(t),
                        {
                            key: 'missing',
                            header: t('reports.missing.count'),
                            kind: 'number',
                            cell: ({ missing, expected }) => `${t('reports.of', { count: number(missing), total: number(expected) })} (${percent(missing / Math.max(1, expected))})`,
                        },
                        { key: 'behind', header: t('reports.missing.behind'), kind: 'number', cell: ({ behind, students }) => t('reports.of', { count: number(behind), total: number(students) }) },
                        { key: 'activities', header: t('reports.missing.activities'), kind: 'number', cell: ({ activities }) => number(activities) },
                    ]}
                />
            )}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(path, { unit, term, page })} /> : null}
        </UnitFrame>
    );
}
