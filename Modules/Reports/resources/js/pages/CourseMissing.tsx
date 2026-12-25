import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { AppLink, Badge, Card, CourseFrame, DataTable, Details, EmptyState, Pagination, Row, Select } from '@/ui';

import { ExportLink } from '../components/ExportLink';
import { listUrl } from '../components/listUrl';
import { Meaning } from '../components/Meaning';
import { personColumns } from '../components/personColumns';
import { ReportPicker } from '../components/ReportPicker';
import type { CourseReportProps, Pages, Person } from '../components/types';
import { useReportsT } from '../components/words';

import '../components/reports.css';

/** ActivityOptionData */
interface Activity {
    readonly id: number;
    readonly title: string;
    readonly dueAt: string | null;
    readonly missing: number;
}

interface MissingRow {
    readonly person: Person;
    readonly items: readonly { readonly id: number; readonly title: string; readonly state: 'nothing' | 'draft' | 'returned' | 'started' }[];
}

type CourseMissingProps = CourseReportProps & {
    readonly activities: readonly Activity[];
    /** The chosen activity. Null for everything whose date has passed. */
    readonly item: number | null;
    /** How many students the course has. */
    readonly students: number;
    readonly rows: readonly MissingRow[];
    readonly pages: Pages;
    /** Where the reader sees everybody's work in the chosen activity. */
    readonly workUrl: string | null;
};

export default function CourseMissing({ course, reports, canExport, activities, item, students, rows, pages, workUrl }: CourseMissingProps): ReactNode {
    const t = useReportsT();
    const { deadline, number } = useFormat();
    const path = `/courses/${course.id}/reports/missing`;
    const dueAt = activities.find(({ id }) => id === item)?.dueAt ?? null;

    return (
        <CourseFrame course={course} tab="reports" actions={canExport ? <ExportLink href={listUrl(`${path}/export`, { item })} /> : null}>
            <ReportPicker current="missing" reports={reports} />
            <Row fields>
                <Select
                    label={t('reports.missing.activity')}
                    value={String(item ?? '')}
                    options={[
                        { value: '', label: t('reports.missing.all') },
                        ...activities.map(({ id, title, missing }) => ({ value: String(id), label: t('reports.missing.option', { title, count: number(missing) }) })),
                    ]}
                    onChange={(event) => {
                        router.visit(listUrl(path, { item: event.target.value }), { preserveState: true, preserveScroll: true });
                    }}
                />
            </Row>
            <Card title={t('reports.summary')} action={workUrl === null ? undefined : <AppLink href={workUrl}>{t('reports.missing.open')}</AppLink>}>
                <Details
                    items={[
                        { key: 'behind', label: t('reports.missing.behind'), value: t('reports.of', { count: number(pages.total), total: number(students) }) },
                        ...(dueAt === null ? [] : [{ key: 'due', label: t('reports.missing.due'), value: deadline(dueAt) }]),
                    ]}
                />
            </Card>
            <Meaning>{t(item === null ? 'reports.missing.meaning' : 'reports.missing.meaning_one')}</Meaning>
            {pages.total === 0 ? (
                <EmptyState title={t('reports.missing.none')}>{t('reports.missing.none_text')}</EmptyState>
            ) : (
                <DataTable
                    cards
                    caption={t('reports.missing.title')}
                    rows={rows}
                    rowKey={({ person }) => person.id}
                    columns={[
                        ...personColumns(t, rows),
                        { key: 'count', header: t('reports.missing.count'), kind: 'number', cell: ({ items }) => number(items.length) },
                        {
                            key: 'work',
                            header: t('reports.missing.work'),
                            cell: ({ items }) => (
                                <ul className="k-report-work">
                                    {items.map(({ id, title, state }) => (
                                        <li key={id}>
                                            <bdi>{title}</bdi>
                                            {state === 'nothing' ? null : (
                                                <>
                                                    {' '}
                                                    <Badge>{t(`reports.missing.state.${state}`)}</Badge>
                                                </>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            ),
                        },
                    ]}
                />
            )}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(path, { item, page })} /> : null}
        </CourseFrame>
    );
}
