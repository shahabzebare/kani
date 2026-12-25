import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Card, Columns, CourseFrame, DataTable, Details, EmptyState, Pagination, Row, Select } from '@/ui';

import { Bands, type Band } from '../components/Bands';
import { ExportLink } from '../components/ExportLink';
import { listUrl } from '../components/listUrl';
import { Meaning } from '../components/Meaning';
import { personColumns } from '../components/personColumns';
import { ReportPicker } from '../components/ReportPicker';
import { totalKinds, type CourseReportProps, type Pages, type Person, type TotalKind } from '../components/types';
import { useReportsT } from '../components/words';

interface GradeRow {
    readonly person: Person;
    readonly percent: number;
    readonly letter: string | null;
    readonly isPass: boolean | null;
}

type CourseGradesProps = CourseReportProps & {
    /** One column of the gradebook, or null for a course total. `band` is a letter by its place. */
    readonly filter: { readonly column: number | null; readonly total: TotalKind; readonly band: number | null };
    readonly columns: readonly { readonly id: number; readonly title: string }[];
    readonly isUpdating: boolean;
    /** SpreadData. In percent. */
    readonly spread: {
        readonly students: number;
        readonly marked: number;
        readonly average: number | null;
        readonly median: number | null;
        readonly lowest: number | null;
        readonly highest: number | null;
        readonly passed: number | null;
    };
    readonly bands: readonly Band[];
    readonly rows: readonly GradeRow[];
    readonly pages: Pages;
};

const figures = ['average', 'median', 'lowest', 'highest'] as const;

export default function CourseGrades({ course, reports, canExport, filter, columns, isUpdating, spread, bands, rows, pages }: CourseGradesProps): ReactNode {
    const t = useReportsT();
    const { number } = useFormat();
    const path = `/courses/${course.id}/reports/grades`;
    const what = { column: filter.column, total: filter.total === 'final' ? 'final' : null };
    const percent = (value: number): ReactNode => <bdi dir="ltr">{number(value, 1)}%</bdi>;

    const show = (query: Readonly<Record<string, string | number | null>>): void => {
        router.visit(listUrl(path, query), { preserveState: true, preserveScroll: true });
    };

    return (
        <CourseFrame course={course} tab="reports" actions={canExport ? <ExportLink href={listUrl(`${path}/export`, { ...what, band: filter.band })} /> : null}>
            <ReportPicker current="grades" reports={reports} />
            <Row fields>
                <Select
                    label={t('reports.grades.what')}
                    value={String(filter.column ?? filter.total)}
                    options={[...totalKinds.map((value) => ({ value, label: t(`reports.grades.${value}`) })), ...columns.map(({ id, title }) => ({ value: String(id), label: title }))]}
                    onChange={(event) => {
                        const { value } = event.target;
                        const isTotal = totalKinds.some((kind) => kind === value);
                        show({ column: isTotal ? null : value, total: value === 'final' ? value : null });
                    }}
                />
            </Row>
            {isUpdating ? <Alert icon="clock" title={t('reports.grades.updating')} /> : null}
            <Meaning>{t('reports.grades.meaning')}</Meaning>
            {spread.marked === 0 ? (
                <EmptyState title={t('reports.grades.none')}>{t('reports.grades.none_text')}</EmptyState>
            ) : (
                <>
                    <Columns
                        side={
                            <Card title={t('reports.summary')}>
                                <Details
                                    items={[
                                        { key: 'marked', label: t('reports.grades.marked'), value: t('reports.of', { count: number(spread.marked), total: number(spread.students) }) },
                                        ...(spread.passed === null
                                            ? []
                                            : [{ key: 'passed', label: t('reports.grades.passed'), value: t('reports.of', { count: number(spread.passed), total: number(spread.marked) }) }]),
                                        ...figures.map((key) => ({ key, label: t(`reports.grades.${key}`), value: percent(spread[key] ?? 0) })),
                                    ]}
                                />
                            </Card>
                        }
                    >
                        <Card title={t('reports.grades.bands')}>
                            <Bands bands={bands} total={spread.marked} />
                        </Card>
                    </Columns>
                    <Row fields>
                        <Select
                            label={t('reports.grades.letter')}
                            value={String(filter.band ?? '')}
                            options={[
                                { value: '', label: t('reports.grades.everyone') },
                                ...bands.map(({ label, count }, index) => ({ value: String(index), label: t('reports.missing.option', { title: label, count: number(count) }), disabled: count === 0 })),
                            ]}
                            onChange={(event) => {
                                show({ ...what, band: event.target.value });
                            }}
                        />
                    </Row>
                    {rows.length === 0 ? null : (
                        <DataTable
                            cards
                            caption={t('reports.grades.title')}
                            rows={rows}
                            rowKey={({ person }) => person.id}
                            columns={[
                                ...personColumns(t, rows),
                                { key: 'mark', header: t('reports.grades.mark'), kind: 'number', cell: (row) => percent(row.percent) },
                                { key: 'letter', header: t('reports.grades.letter'), cell: ({ letter }) => <bdi>{letter ?? ''}</bdi> },
                                {
                                    key: 'result',
                                    header: t('reports.grades.result'),
                                    cell: ({ isPass }) => (isPass === null ? '' : t(isPass ? 'reports.grades.passed' : 'reports.grades.failed')),
                                },
                            ]}
                        />
                    )}
                    {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(path, { ...what, band: filter.band, page })} /> : null}
                </>
            )}
        </CourseFrame>
    );
}
