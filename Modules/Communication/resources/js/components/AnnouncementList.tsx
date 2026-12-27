import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { AppLink, Badge, EmptyState, Pagination, Stack, StatusBadge } from '@/ui';

import type { Announcement, Pages } from './types';
import { useAgo } from './useAgo';
import { useCommunicationT } from './words';

import './communication.css';

interface AnnouncementListProps {
    readonly announcements: readonly Announcement[];
    readonly pages: Pages;
    /** Drafts and planned ones, for people who may change them. */
    readonly notPublished: readonly Announcement[];
    readonly path: string;
}

/** What isn't published yet, then everything that is, the newest first. */
export function AnnouncementList({ announcements, pages, notPublished, path }: AnnouncementListProps): ReactNode {
    const t = useCommunicationT();

    return (
        <Stack>
            {notPublished.length === 0 ? null : (
                <section aria-labelledby="not-published">
                    <h2 className="k-news__heading" id="not-published">
                        {t('announcements.not_published')}
                    </h2>
                    <Rows rows={notPublished} />
                </section>
            )}
            {announcements.length === 0 ? <EmptyState title={t('announcements.empty')}>{t('announcements.empty_text')}</EmptyState> : <Rows rows={announcements} />}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => (page === 1 ? path : `${path}?page=${page}`)} /> : null}
        </Stack>
    );
}

function Rows({ rows }: { readonly rows: readonly Announcement[] }): ReactNode {
    return (
        <ul className="k-news">
            {rows.map((row) => (
                <NewsRow key={row.id} row={row} />
            ))}
        </ul>
    );
}

function NewsRow({ row }: { readonly row: Announcement }): ReactNode {
    const ago = useAgo();
    const isNew = row.status === 'published' && !row.isRead;

    return (
        <li className="k-news__item" data-new={isNew}>
            <div className="k-news__head">
                <AppLink className="k-news__title" href={row.url} prefetch={false}>
                    <bdi>{row.title}</bdi>
                </AppLink>
                {isNew ? <StatusBadge status="new" /> : null}
                <AnnouncementBadges announcement={row} />
            </div>
            <p className="k-news__text" dir="auto">
                {row.excerpt}
            </p>
            <p className="k-news__meta">
                {[row.place, row.author?.name, row.status === 'published' && row.publishedAt !== null ? ago(row.publishedAt) : null]
                    .filter((part) => typeof part === 'string')
                    .map((part) => (
                        <bdi key={part}>{part}</bdi>
                    ))}
            </p>
        </li>
    );
}

export function AnnouncementBadges({ announcement }: { readonly announcement: Announcement }): ReactNode {
    const t = useCommunicationT();
    const { deadline } = useFormat();
    const { status, isUrgent, isPinned, audience, group, publishedAt } = announcement;

    return (
        <>
            {status === 'draft' ? <StatusBadge status="draft" /> : null}
            {status === 'scheduled' && publishedAt !== null ? (
                <Badge tone="info" icon="clock">
                    {t('announcements.planned_for', { time: deadline(publishedAt) })}
                </Badge>
            ) : null}
            {isUrgent ? (
                <Badge tone="danger" icon="warning">
                    {t('announcements.urgent')}
                </Badge>
            ) : null}
            {isPinned ? <Badge icon="flag">{t('announcements.pinned')}</Badge> : null}
            {audience === 'group' ? <Badge icon="users">{group === null ? t('announcements.group_deleted') : <bdi>{group}</bdi>}</Badge> : null}
            {audience === 'staff' ? <Badge icon="lock">{t('announcements.audience.staff')}</Badge> : null}
        </>
    );
}
