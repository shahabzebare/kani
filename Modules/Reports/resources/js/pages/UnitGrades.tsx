import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { DataTable, EmptyState, Pagination, Select } from '@/ui';

import { courseColumns, type CourseRow } from '../components/courseColumns';
import { listUrl } from '../components/listUrl';
import { Meaning } from '../components/Meaning';
import { totalKinds, type Pages, type Term, type TotalKind, type UnitReportProps } from '../components/types';
import { TermSelect, UnitFrame } from '../components/UnitFrame';
import { useReportsT } from '../components/words';

type UnitGradesProps = UnitReportProps & {
    readonly terms: readonly Term[];
    readonly term: number;
    readonly total: TotalKind;
    readonly calculatedAt: string;
    /** CourseSpreadData. Averages are in percent. */
    readonly rows: readonly (CourseRow & {
        readonly students: number;
        readonly marked: number;
        readonly average: number;
        readonly median: number;
        readonly passed: number | null;
    })[];
    readonly pages: Pages;
};

const path = '/admin/reports/grades';

export default function UnitGrades({ reports, units, unit, terms, term, total, calculatedAt, rows, pages }: UnitGradesProps): ReactNode {
    const t = useReportsT();
    const { deadline, number } = useFormat();
    const mark = (value: number): ReactNode => <bdi dir="ltr">{number(value, 1)}%</bdi>;

    const show = (changes: { readonly unit?: number | null; readonly term?: number; readonly total?: string }): void => {
        router.visit(listUrl(path, { unit, term, total, ...changes }), { preserveState: true, preserveScroll: true });
    };

    return (
        <UnitFrame
            kind="grades"
            title={t('reports.grades.title')}
            reports={reports}
            units={units}
            unit={unit}
            exportUrl={listUrl(`${path}/export`, { unit, term, total })}
            onUnit={(value) => {
                show({ unit: value });
            }}
            filters={
                <>
                    <TermSelect
                        terms={terms}
                        value={term}
                        onChange={(value) => {
                            show({ term: value });
                        }}
                    />
                    <Select
                        label={t('reports.grades.what')}
                        value={total}
                        options={totalKinds.map((value) => ({ value, label: t(`reports.grades.${value}`) }))}
                        onChange={(event) => {
                            show({ total: event.target.value });
                        }}
                    />
                </>
            }
        >
            <Meaning>
                {t('reports.grades.meaning')} {t('reports.calculated', { time: deadline(calculatedAt) })}
            </Meaning>
            {rows.length === 0 ? (
                <EmptyState title={t('reports.grades.none')}>{t('reports.grades.unit_none_text')}</EmptyState>
            ) : (
                <DataTable
                    cards
                    caption={t('reports.grades.title')}
                    rows={rows}
                    rowKey={({ id }) => id}
                    columns={[
                        ...courseColumns<(typeof rows)[number]>(t),
                        { key: 'average', header: t('reports.grades.average'), kind: 'number', cell: ({ average }) => mark(average) },
                        { key: 'median', header: t('reports.grades.median'), kind: 'number', cell: ({ median }) => mark(median) },
                        {
                            key: 'passed',
                            header: t('reports.grades.passed'),
                            kind: 'number',
                            cell: ({ passed, marked }) => (passed === null ? '' : t('reports.of', { count: number(passed), total: number(marked) })),
                        },
                        { key: 'marked', header: t('reports.grades.marked'), kind: 'number', cell: ({ marked, students }) => t('reports.of', { count: number(marked), total: number(students) }) },
                    ]}
                />
            )}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(path, { unit, term, total, page })} /> : null}
        </UnitFrame>
    );
}
