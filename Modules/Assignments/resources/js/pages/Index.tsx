import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { AppLink, Badge, ButtonLink, CourseFrame, DataTable, EmptyState, Pagination, Row, type CourseHeader } from '@/ui';

import type { Pages } from '../components/types';
import { useAssignmentT } from '../components/words';
import { listUrl } from '../listUrl';

/** AssignmentRowData on the server. */
interface AssignmentRow {
    readonly id: number;
    readonly title: string;
    readonly isVisible: boolean;
    readonly dueAt: string | null;
    readonly submitted: number;
    readonly needsGrading: number;
    readonly url: string;
}

interface IndexProps {
    readonly course: CourseHeader;
    readonly assignments: readonly AssignmentRow[];
    readonly pages: Pages;
    /** Null for people who may not change the course's settings. */
    readonly lateRulesUrl: string | null;
}

export default function Index({ course, assignments, pages, lateRulesUrl }: IndexProps): ReactNode {
    const t = useAssignmentT();
    const { deadline, number } = useFormat();

    return (
        <CourseFrame
            course={course}
            tab="assignments"
            actions={
                lateRulesUrl === null ? null : (
                    <ButtonLink icon="clock" href={lateRulesUrl} prefetch={false}>
                        {t('assignments.late.title')}
                    </ButtonLink>
                )
            }
        >
            {assignments.length === 0 ? (
                <EmptyState title={t('assignments.index.empty')}>{t('assignments.index.empty_text')}</EmptyState>
            ) : (
                <>
                    <DataTable
                        cards
                        caption={t('assignments.tab')}
                        rows={assignments}
                        rowKey={({ id }) => id}
                        columns={[
                            {
                                key: 'title',
                                header: t('assignments.type.label'),
                                cell: ({ title, url, isVisible }) => (
                                    <Row gap={2}>
                                        <AppLink href={url}>
                                            <bdi>{title}</bdi>
                                        </AppLink>
                                        {isVisible ? null : <Badge icon="lock">{t('ui.hidden')}</Badge>}
                                    </Row>
                                ),
                            },
                            { key: 'due', header: t('assignments.facts.due'), cell: ({ dueAt }) => (dueAt === null ? '—' : deadline(dueAt)) },
                            { key: 'submitted', header: t('assignments.queue.submitted'), kind: 'number', cell: ({ submitted }) => number(submitted) },
                            {
                                key: 'waiting',
                                header: t('assignments.queue.needs_grading'),
                                kind: 'number',
                                cell: ({ needsGrading }) => (needsGrading === 0 ? '0' : <Badge tone="info">{number(needsGrading)}</Badge>),
                            },
                        ]}
                    />
                    {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(`/courses/${course.id}/assignments`, { page }, { page: 1 })} /> : null}
                </>
            )}
        </CourseFrame>
    );
}
