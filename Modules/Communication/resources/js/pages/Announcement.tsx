import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Button, ButtonLink, ConfirmDialog, FileList, Prose, Row, type CourseHeader, type UploadedFile } from '@/ui';

import { AnnouncementFrame } from '../components/AnnouncementFrame';
import { AnnouncementBadges } from '../components/AnnouncementList';
import type { Announcement as AnnouncementInfo } from '../components/types';
import { useAgo } from '../components/useAgo';
import { useCommunicationT } from '../components/words';

import '../components/communication.css';

interface AnnouncementProps {
    readonly course: CourseHeader | null;
    readonly announcement: AnnouncementInfo;
    readonly body: string;
    readonly files: readonly UploadedFile[];
    readonly pinnedUntil: string | null;
    /** Null for readers. */
    readonly manage: { readonly editUrl: string; readonly action: string; readonly readBy: number } | null;
}

export default function Announcement({ course, announcement, body, files, pinnedUntil, manage }: AnnouncementProps): ReactNode {
    const t = useCommunicationT();
    const { date, deadline } = useFormat();
    const ago = useAgo();
    const [asking, setAsking] = useState(false);
    const { title, author, place, status, publishedAt, editedAt } = announcement;
    const isPublished = status === 'published';

    return (
        <AnnouncementFrame
            course={course}
            title={title}
            meta={
                <>
                    {place === null ? null : <bdi>{place}</bdi>}
                    {author === null ? null : <bdi>{author.name}</bdi>}
                    {isPublished && publishedAt !== null ? <time dateTime={publishedAt}>{ago(publishedAt)}</time> : null}
                    <AnnouncementBadges announcement={announcement} />
                </>
            }
            actions={
                manage === null ? null : (
                    <Row gap={2}>
                        <ButtonLink icon="edit" href={manage.editUrl} prefetch={false}>
                            {t('ui.edit')}
                        </ButtonLink>
                        <Button
                            variant="ghost"
                            icon="trash"
                            onClick={() => {
                                setAsking(true);
                            }}
                        >
                            {t('communication.delete')}
                        </Button>
                    </Row>
                )
            }
        >
            <div className="k-reading">
                {isPublished ? null : (
                    <Alert title={t(status === 'draft' ? 'announcements.is_draft' : 'announcements.is_planned')}>{t('announcements.only_staff_see')}</Alert>
                )}
                <div dir="auto">
                    <Prose html={body} />
                </div>
                {files.length === 0 ? null : <FileList files={files} />}
                {editedAt === null && manage === null ? null : (
                    <p className="k-news__meta">
                        {editedAt === null ? null : <span>{t('communication.edited_at', { time: deadline(editedAt) })}</span>}
                        {manage === null || !isPublished ? null : <span>{t.plural('announcements.read_by', manage.readBy)}</span>}
                        {manage === null || pinnedUntil === null ? null : <span>{t('announcements.pinned_until', { date: date(pinnedUntil) })}</span>}
                    </p>
                )}
            </div>
            {manage === null ? null : (
                <ConfirmDialog
                    destructive
                    open={asking}
                    onClose={() => {
                        setAsking(false);
                    }}
                    title={t('announcements.delete_title')}
                    description={t(isPublished ? 'announcements.delete_text' : 'announcements.delete_unread_text')}
                    confirmLabel={t('communication.delete')}
                    onConfirm={() => {
                        router.delete(manage.action);
                    }}
                />
            )}
        </AnnouncementFrame>
    );
}
