import { Head, router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useAppearance } from '@/shell';
import { Badge, Card, CourseCard, CourseRow, EmptyState, Grid, PageHeader, Pagination, Stack, type CourseSummary } from '@/ui';

import { listUrl } from '../components/listUrl';
import { SearchForm } from '../components/SearchForm';
import type { CourseCardInfo, Pages } from '../components/types';
import { useCourseT } from '../components/words';

interface MyCoursesProps {
    readonly courses: readonly CourseCardInfo[];
    readonly pages: Pages;
    readonly search: string | null;
}

const bands = [1, 2, 3, 4, 5] as const;

export default function MyCourses({ courses, pages, search }: MyCoursesProps): ReactNode {
    const t = useCourseT();
    const { style } = useAppearance();
    const isSearching = search !== null && search !== '';

    const list = courses.map((course): CourseSummary & { readonly id: number } => ({
        id: course.id,
        href: course.url,
        code: course.code,
        title: course.title,
        teacher: [course.teachers.join(' · '), course.term].filter((part) => part !== null && part !== '').join(' · '),
        band: bands[course.id % bands.length] ?? 1,
        ...(course.isArchived ? { badge: <Badge>{t('ui.archived')}</Badge> } : {}),
        ...(course.isVisible || course.isArchived ? {} : { badge: <Badge icon="lock">{t('ui.hidden')}</Badge> }),
    }));

    return (
        <Stack>
            <Head title={t('courses.mine.title')} />
            <PageHeader title={t('courses.mine.title')} />
            {isSearching || pages.total > 8 ? (
                <SearchForm
                    label={t('courses.mine.search')}
                    value={search ?? ''}
                    onSearch={(text) => {
                        router.visit(listUrl('/courses', { search: text }), { preserveState: true, replace: true });
                    }}
                />
            ) : null}
            {list.length === 0 ? (
                <EmptyState title={t(isSearching ? 'courses.none_found' : 'courses.mine.empty')}>
                    {t(isSearching ? 'courses.none_found_text' : 'courses.mine.empty_text')}
                </EmptyState>
            ) : null}
            {list.length > 0 && style === 'classic' ? (
                <Card title={t('courses.mine.title')} flush>
                    {list.map((course) => (
                        <CourseRow key={course.id} course={course} />
                    ))}
                </Card>
            ) : null}
            {list.length > 0 && style === 'modern' ? (
                <Grid>
                    {list.map((course) => (
                        <CourseCard key={course.id} course={course} />
                    ))}
                </Grid>
            ) : null}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl('/courses', { search, page })} /> : null}
        </Stack>
    );
}
