import { lazy, Suspense, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { useAppearance } from '@/shell';
import { Alert, AppLink, Badge, ButtonLink, CourseFrame, CourseOutline, EmptyState, Loading, Prose, Row, Skeleton, type CourseSection } from '@/ui';

import { itemMeta, typeIcon } from '../components/items';
import { currentSectionId, useSectionNames } from '../components/sections';
import type { CoursePageProps, OutlineItem } from '../components/types';
import { useCourseT } from '../components/words';

// Students never edit, so they never download this.
const EditOutline = lazy(() => import('../components/EditOutline').then((module) => ({ default: module.EditOutline })));

export default function Course(props: CoursePageProps): ReactNode {
    const { course, altTitle, summary, notices, people, mode, canEdit, seesHidden, sections } = props;
    const t = useCourseT();
    const editUrl = `${course.url}?mode=edit`;
    const isEmpty = sections.every((section) => section.items.length === 0 && section.summary === null && section.isVisible);

    return (
        <CourseFrame
            course={course}
            tab="course"
            meta={
                <>
                    {altTitle === null ? null : <bdi>{altTitle}</bdi>}
                    {people.teachers.length === 0 ? null : <span>{people.teachers.join(' · ')}</span>}
                    <span>{t.plural('courses.students', people.students)}</span>
                </>
            }
            actions={
                <Row gap={2}>
                    {seesHidden && mode === 'view' ? (
                        <ButtonLink variant="ghost" href={`${course.url}?mode=student`}>
                            {t('courses.student_view')}
                        </ButtonLink>
                    ) : null}
                    {canEdit && mode === 'view' ? (
                        <ButtonLink icon="edit" href={editUrl}>
                            {t('courses.edit')}
                        </ButtonLink>
                    ) : null}
                    {mode === 'edit' ? (
                        <ButtonLink variant="primary" icon="check" href={course.url}>
                            {t('courses.done_editing')}
                        </ButtonLink>
                    ) : null}
                </Row>
            }
        >
            {mode === 'student' ? (
                <Alert title={t('courses.student_view_title')}>
                    <AppLink href={course.url}>{t('courses.student_view_end')}</AppLink>
                </Alert>
            ) : null}
            {notices.map((notice) => (
                <Alert key={notice.url} tone={notice.isUrgent ? 'danger' : 'info'} icon="megaphone" title={notice.title}>
                    <p>{notice.text}</p>
                    <AppLink href={notice.url} prefetch={false}>
                        {t('courses.read_notice')}
                    </AppLink>
                </Alert>
            ))}
            {summary === null || mode === 'edit' ? null : <Prose html={summary} />}
            {mode === 'edit' ? (
                <Suspense
                    fallback={
                        <Loading label={course.title}>
                            <Skeleton height={320} />
                        </Loading>
                    }
                >
                    <EditOutline {...props} />
                </Suspense>
            ) : null}
            {mode !== 'edit' && isEmpty ? (
                <EmptyState
                    title={t('courses.empty_title')}
                    actions={
                        canEdit && mode === 'view' ? (
                            <ButtonLink variant="primary" icon="plus" href={editUrl}>
                                {t('courses.add_content')}
                            </ButtonLink>
                        ) : undefined
                    }
                >
                    {t(canEdit && mode === 'view' ? 'courses.empty_teacher' : 'courses.empty_text')}
                </EmptyState>
            ) : null}
            {mode !== 'edit' && !isEmpty ? <ReadOutline {...props} /> : null}
        </CourseFrame>
    );
}

function ReadOutline({ sections, highlightedSectionId, startsOn, today, types, seesHidden, mode }: CoursePageProps): ReactNode {
    const t = useCourseT();
    const format = useFormat();
    const { style } = useAppearance();
    const names = useSectionNames(startsOn);
    const current = currentSectionId({ sections, highlightedSectionId, startsOn, today });
    const asStudent = !seesHidden || mode === 'student';

    const activity = (item: OutlineItem): CourseSection['activities'][number] => ({
        key: String(item.id),
        href: item.url,
        icon: typeIcon(types, item.type),
        title: item.title,
        meta: itemMeta(item, types, t, format),
        ...(item.isVisible ? {} : { badge: <Badge icon="lock">{t('ui.hidden')}</Badge> }),
        ...(item.description === null ? {} : { note: <Prose html={item.description} /> }),
        ...(item.facts.target === null ? {} : { external: item.facts.target }),
    });

    return (
        <CourseOutline
            look={style}
            sections={sections
                .filter((section) => section.number > 0 || section.items.length > 0 || section.summary !== null)
                .map((section) => {
                    const isCurrent = section.id === current;

                    return {
                        key: String(section.id),
                        title: names.title(section),
                        meta: [names.dates(section), section.items.length === 0 ? null : t.plural('courses.items', section.items.length)]
                            .filter((part) => part !== null)
                            .join(' · '),
                        // "03" beside "Section 3" would say it twice.
                        ...(section.number === 0 || section.title === null ? {} : { number: String(section.number).padStart(2, '0') }),
                        ...(section.summary === null ? {} : { summary: <Prose html={section.summary} /> }),
                        badge: (
                            <>
                                {isCurrent ? <Badge tone="info">{t(highlightedSectionId === null ? 'courses.this_week' : 'courses.highlighted')}</Badge> : null}
                                {section.isVisible ? null : <Badge icon="lock">{t(asStudent ? 'courses.not_available' : 'ui.hidden')}</Badge>}
                            </>
                        ),
                        activities: section.items.map(activity),
                        open: isCurrent || section.number === 0 || current === null,
                        current: isCurrent,
                    };
                })}
        />
    );
}
