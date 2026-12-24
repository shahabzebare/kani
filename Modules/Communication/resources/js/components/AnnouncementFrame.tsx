import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Breadcrumbs, CourseFrame, PageHeader, Row, Stack, type CourseHeader } from '@/ui';

import { useCommunicationT } from './words';

interface AnnouncementFrameProps {
    /** Null outside courses. */
    readonly course: CourseHeader | null;
    readonly title: string;
    readonly meta?: ReactNode;
    readonly actions?: ReactNode;
    readonly children: ReactNode;
}

/** The top of a page one step inside the announcements of a course or of the university. */
export function AnnouncementFrame({ course, title, meta, actions, children }: AnnouncementFrameProps): ReactNode {
    const t = useCommunicationT();
    const list = { label: t('announcements.title'), href: course === null ? '/announcements' : `/courses/${course.id}/announcements` };

    if (course !== null) {
        return (
            <CourseFrame course={course} title={title} trail={[list]} meta={meta} actions={actions}>
                {children}
            </CourseFrame>
        );
    }

    return (
        <Stack>
            <Head title={title} />
            <Breadcrumbs trail={[list]} current={title} />
            <PageHeader title={title} meta={<Row gap={2}>{meta}</Row>} actions={actions} />
            {children}
        </Stack>
    );
}
