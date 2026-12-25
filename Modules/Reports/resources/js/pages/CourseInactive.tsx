import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Card, CourseFrame, DataTable, Details, EmptyState, Pagination, Row } from '@/ui';

import { DaysSelect } from '../components/DaysSelect';
import { ExportLink } from '../components/ExportLink';
import { listUrl } from '../components/listUrl';
import { Meaning } from '../components/Meaning';
import { personColumns } from '../components/personColumns';
import { ReportPicker } from '../components/ReportPicker';
import { usualQuietDays, type CourseReportProps, type Pages, type Person } from '../components/types';
import { useReportsT } from '../components/words';

type CourseInactiveProps = CourseReportProps & {
    readonly days: number;
    readonly students: number;
    readonly isOver: boolean;
    readonly rows: readonly { readonly person: Person; readonly lastActiveAt: string | null }[];
    readonly pages: Pages;
};

export default function CourseInactive({ course, reports, canExport, days, students, isOver, rows, pages }: CourseInactiveProps): ReactNode {
    const t = useReportsT();
    const { deadline, number } = useFormat();
    const path = `/courses/${course.id}/reports/inactive`;
    const chosen = days === usualQuietDays ? null : days;

    if (isOver) {
        return (
            <CourseFrame course={course} tab="reports">
                <ReportPicker current="inactive" reports={reports} />
                <EmptyState title={t('reports.inactive.over')}>{t('reports.inactive.over_text')}</EmptyState>
            </CourseFrame>
        );
    }

    return (
        <CourseFrame course={course} tab="reports" actions={canExport ? <ExportLink href={listUrl(`${path}/export`, { days: chosen })} /> : null}>
            <ReportPicker current="inactive" reports={reports} />
            <Row fields>
                <DaysSelect
                    value={days}
                    onChange={(value) => {
                        router.visit(listUrl(path, { days: value }), { preserveState: true, preserveScroll: true });
                    }}
                />
            </Row>
            <Card title={t('reports.summary')}>
                <Details items={[{ key: 'count', label: t('reports.students'), value: t('reports.of', { count: number(pages.total), total: number(students) }) }]} />
            </Card>
            <Meaning>{t('reports.inactive.meaning', { days: number(days) })}</Meaning>
            {pages.total === 0 ? (
                <EmptyState title={t('reports.inactive.none')}>{t('reports.inactive.none_text')}</EmptyState>
            ) : (
                <DataTable
                    cards
                    caption={t('reports.inactive.title')}
                    rows={rows}
                    rowKey={({ person }) => person.id}
                    columns={[
                        ...personColumns(t, rows),
                        { key: 'last', header: t('reports.inactive.last'), cell: ({ lastActiveAt }) => (lastActiveAt === null ? t('reports.inactive.never') : deadline(lastActiveAt)) },
                    ]}
                />
            )}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(path, { days: chosen, page })} /> : null}
        </CourseFrame>
    );
}
