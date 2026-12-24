import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { joinFacts } from '@/i18n';
import { AppLink, Card, Code, EmptyState, PageHeader, Pagination, ProgressBar, Stack } from '@/ui';

import type { Pages } from '../components/types';
import { listUrl } from '../components/urls';
import { usePercent } from '../components/usePercent';
import { useGradesT } from '../components/words';

import '../components/gradebook.css';

/** CourseGradeData on the server. */
interface CourseGrade {
    readonly id: number;
    readonly code: string;
    readonly title: string;
    readonly url: string;
    readonly isArchived: boolean;
    /** False in the courses the reader teaches. */
    readonly isStudent: boolean;
    readonly running: string | null;
    readonly counted: number;
    readonly total: number;
}

export default function MyGrades({ courses, pages }: { readonly courses: readonly CourseGrade[]; readonly pages: Pages }): ReactNode {
    const t = useGradesT();
    const percent = usePercent();

    return (
        <Stack>
            <Head title={t('grades.mine.title')} />
            <PageHeader title={t('grades.mine.title')} />
            {courses.length === 0 ? (
                <EmptyState title={t('grades.mine.none')}>{t('grades.mine.none_text')}</EmptyState>
            ) : (
                <Card flush title={t('grades.mine.courses')}>
                    <ul className="k-links">
                        {courses.map((course) => (
                            <li key={course.id}>
                                <AppLink className="k-links__row" href={course.url}>
                                    <span className="k-links__text">
                                        <Code>{course.code}</Code>
                                        <strong>
                                            <bdi>{course.title}</bdi>
                                        </strong>
                                        <span className="k-note">
                                            {joinFacts([course.isStudent ? t('grades.counted', { count: course.counted, total: course.total }) : t('grades.title'), course.isArchived ? t('ui.archived') : null])}
                                        </span>
                                        {course.running === null ? null : <ProgressBar label={t('grades.total_so_far')} value={Number(course.running) / 100} />}
                                    </span>
                                    {course.isStudent ? (
                                        <span className="k-links__value">
                                            <strong>{percent(course.running)}</strong>
                                            <span className="k-note">{t('grades.total_so_far')}</span>
                                        </span>
                                    ) : null}
                                </AppLink>
                            </li>
                        ))}
                    </ul>
                </Card>
            )}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl('/grades', { page })} /> : null}
        </Stack>
    );
}
