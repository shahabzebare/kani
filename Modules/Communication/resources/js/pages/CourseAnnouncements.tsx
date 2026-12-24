import type { ReactNode } from 'react';

import { ButtonLink, CourseFrame, type CourseHeader } from '@/ui';

import { AnnouncementList } from '../components/AnnouncementList';
import type { Announcement, Pages } from '../components/types';
import { useCommunicationT } from '../components/words';

interface CourseAnnouncementsProps {
    readonly course: CourseHeader;
    readonly announcements: readonly Announcement[];
    readonly pages: Pages;
    readonly notPublished: readonly Announcement[];
    /** Null for people who may not announce anything here. */
    readonly createUrl: string | null;
}

export default function CourseAnnouncements({ course, createUrl, ...list }: CourseAnnouncementsProps): ReactNode {
    const t = useCommunicationT();

    return (
        <CourseFrame
            course={course}
            tab="announcements"
            actions={
                createUrl === null ? null : (
                    <ButtonLink variant="primary" icon="plus" href={createUrl}>
                        {t('announcements.new')}
                    </ButtonLink>
                )
            }
        >
            <AnnouncementList {...list} path={`/courses/${course.id}/announcements`} />
        </CourseFrame>
    );
}
