import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { ButtonLink, PageHeader, Stack } from '@/ui';

import { AnnouncementList } from '../components/AnnouncementList';
import type { Announcement, Pages } from '../components/types';
import { useCommunicationT } from '../components/words';

interface AnnouncementsProps {
    readonly announcements: readonly Announcement[];
    readonly pages: Pages;
    readonly notPublished: readonly Announcement[];
    /** Null for people who may not announce anything outside a course. */
    readonly createUrl: string | null;
}

/** Everything announced to this person, from every course, unit and the university. */
export default function Announcements({ createUrl, ...list }: AnnouncementsProps): ReactNode {
    const t = useCommunicationT();

    return (
        <Stack>
            <Head title={t('announcements.title')} />
            <PageHeader
                title={t('announcements.title')}
                actions={
                    createUrl === null ? null : (
                        <ButtonLink variant="primary" icon="plus" href={createUrl}>
                            {t('announcements.new')}
                        </ButtonLink>
                    )
                }
            />
            <AnnouncementList {...list} path="/announcements" />
        </Stack>
    );
}
