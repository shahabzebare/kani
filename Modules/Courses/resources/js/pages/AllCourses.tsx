import { Head, router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { joinFacts } from '@/i18n';
import { AppLink, Badge, Button, ButtonLink, Code, DataTable, EmptyState, FilterChips, PageHeader, Pagination, Row, Select, Stack } from '@/ui';

import { listUrl } from '../components/listUrl';
import { SearchForm } from '../components/SearchForm';
import type { CourseCardInfo, OrgUnit, Pages, Term } from '../components/types';
import { idFrom, termOptions, unitOptions } from '../components/units';
import { useCourseT } from '../components/words';

const statuses = ['current', 'hidden', 'archived', 'deleted'] as const;

interface AllCoursesProps {
    readonly courses: readonly CourseCardInfo[];
    readonly pages: Pages;
    readonly filter: {
        readonly search: string | null;
        readonly unit: number | null;
        readonly term: number | null;
        readonly status: (typeof statuses)[number];
    };
    readonly units: readonly OrgUnit[];
    readonly terms: readonly Term[];
    readonly canCreate: boolean;
}

export default function AllCourses({ courses, pages, filter, units, terms, canCreate }: AllCoursesProps): ReactNode {
    const t = useCourseT();
    const isBin = filter.status === 'deleted';

    const address = (changes: Partial<AllCoursesProps['filter'] & { readonly page: number }>): string => {
        const { status, ...rest } = { ...filter, page: 1, ...changes };

        return listUrl('/admin/courses', { ...rest, status: status === 'current' ? null : status });
    };

    const show = (changes: Partial<AllCoursesProps['filter']>): void => {
        router.visit(address(changes), { preserveState: true, preserveScroll: true });
    };

    return (
        <Stack>
            <Head title={t('courses.all.title')} />
            <PageHeader
                title={t('courses.all.title')}
                actions={
                    canCreate ? (
                        <ButtonLink variant="primary" icon="plus" href="/courses/create">
                            {t('courses.new.title')}
                        </ButtonLink>
                    ) : null
                }
            />
            <SearchForm
                label={t('courses.all.search')}
                value={filter.search ?? ''}
                onSearch={(search) => {
                    show({ search });
                }}
            >
                <Select
                    label={t('courses.all.unit')}
                    value={String(filter.unit ?? '')}
                    options={[{ value: '', label: t('courses.all.any_unit') }, ...unitOptions(units)]}
                    onChange={(event) => {
                        show({ unit: idFrom(event.target.value) });
                    }}
                />
                <Select
                    label={t('courses.all.term')}
                    value={String(filter.term ?? '')}
                    options={[{ value: '', label: t('courses.all.any_term') }, ...termOptions(terms)]}
                    onChange={(event) => {
                        show({ term: idFrom(event.target.value) });
                    }}
                />
            </SearchForm>
            <FilterChips
                label={t('courses.all.status')}
                value={filter.status}
                options={statuses.map((value) => ({ value, label: t(`courses.status.${value}`) }))}
                onChange={(status) => {
                    show({ status });
                }}
            />
            {courses.length === 0 ? (
                <EmptyState title={t('courses.none_found')}>{t('courses.none_found_text')}</EmptyState>
            ) : (
                <>
                    <DataTable
                        cards
                        caption={t('courses.all.title')}
                        rows={courses}
                        rowKey={({ id }) => id}
                        columns={[
                            {
                                key: 'title',
                                header: t('courses.all.course'),
                                cell: (course) => (isBin ? <bdi>{course.title}</bdi> : <AppLink href={course.url}><bdi>{course.title}</bdi></AppLink>),
                            },
                            { key: 'code', header: t('courses.all.code'), cell: ({ code }) => <Code>{code}</Code> },
                            { key: 'unit', header: t('courses.all.unit'), cell: ({ orgUnit }) => orgUnit },
                            { key: 'term', header: t('courses.all.term'), cell: ({ term }) => term },
                            { key: 'teachers', header: t('courses.all.teachers'), cell: ({ teachers }) => joinFacts(teachers) },
                            {
                                key: 'status',
                                header: t('courses.all.status'),
                                cell: (course) => (
                                    <Row gap={2}>
                                        {course.isArchived ? <Badge>{t('ui.archived')}</Badge> : null}
                                        {course.isVisible ? null : <Badge icon="lock">{t('ui.hidden')}</Badge>}
                                        {isBin ? (
                                            <Button
                                                size="sm"
                                                onClick={() => {
                                                    router.post(`/courses/${course.id}/restore`);
                                                }}
                                            >
                                                {t('courses.bin.restore')}
                                            </Button>
                                        ) : null}
                                    </Row>
                                ),
                            },
                        ]}
                    />
                    <Pagination {...pages} hrefFor={(page) => address({ page })} />
                </>
            )}
        </Stack>
    );
}
