import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { AppLink, Badge, Button, ButtonLink, CourseFrame, DataTable, EmptyState, Pagination, Prose, Row, type CourseHeader } from '@/ui';

import { NewPosts } from '../components/NewPosts';
import type { BoardMode, Board as BoardInfo, Pages, TopicRow } from '../components/types';
import { useAgo } from '../components/useAgo';
import { useCommunicationT } from '../components/words';

interface BoardProps {
    readonly course: CourseHeader;
    readonly item: BoardInfo;
    readonly mode: BoardMode;
    readonly topics: readonly TopicRow[];
    readonly pages: Pages;
    readonly canStart: boolean;
    readonly editUrl: string | null;
}

/** One discussion with its topics. */
export default function Board({ course, item, mode, topics, pages, canStart, editUrl }: BoardProps): ReactNode {
    const t = useCommunicationT();
    const { number } = useFormat();
    const ago = useAgo();
    const path = `/discussions/${item.id}`;
    const start = canStart ? (
        <ButtonLink variant="primary" icon="plus" href={`${path}/topics/create`}>
            {t('discussions.new_topic')}
        </ButtonLink>
    ) : null;

    return (
        <CourseFrame
            course={course}
            title={item.title}
            trail={[{ label: t('discussions.title'), href: `/courses/${course.id}/discussions` }]}
            meta={item.isVisible ? null : <Badge icon="lock">{t('ui.hidden')}</Badge>}
            actions={
                <Row gap={2}>
                    {editUrl === null ? null : (
                        <ButtonLink icon="edit" href={editUrl} prefetch={false}>
                            {t('ui.edit')}
                        </ButtonLink>
                    )}
                    {topics.length === 0 ? null : start}
                </Row>
            }
        >
            {item.description === null ? null : <Prose html={item.description} />}
            {mode === 'staff_threads' ? <p className="k-field__hint">{t('discussions.staff_start')}</p> : null}
            {topics.length === 0 ? (
                <EmptyState title={t('discussions.no_topics')} actions={start}>
                    {t(canStart ? 'discussions.no_topics_start' : 'discussions.no_topics_wait')}
                </EmptyState>
            ) : (
                <>
                    {topics.some(({ newPosts }) => newPosts > 0) ? (
                        <Row>
                            <Button
                                variant="ghost"
                                size="sm"
                                icon="check"
                                onClick={() => {
                                    router.put(`${path}/read`, {}, { preserveScroll: true });
                                }}
                            >
                                {t('discussions.mark_read')}
                            </Button>
                        </Row>
                    ) : null}
                    <DataTable
                        cards
                        caption={t('discussions.topics')}
                        rows={topics}
                        rowKey={({ id }) => id}
                        columns={[
                            {
                                key: 'topic',
                                header: t('discussions.topic'),
                                cell: ({ title, url, newPosts, isPinned, isLocked }) => (
                                    <Row gap={2}>
                                        {/* Opening a topic marks it as read, so it is never loaded ahead. */}
                                        <AppLink href={url} prefetch={false}>
                                            <bdi>{title}</bdi>
                                        </AppLink>
                                        <NewPosts count={newPosts} />
                                        {isPinned ? <Badge icon="flag">{t('discussions.pinned')}</Badge> : null}
                                        {isLocked ? <Badge icon="lock">{t('discussions.is_locked')}</Badge> : null}
                                    </Row>
                                ),
                            },
                            { key: 'author', header: t('discussions.started_by'), cell: ({ author }) => author?.name ?? '—' },
                            { key: 'replies', header: t('discussions.replies'), kind: 'number', cell: ({ replies }) => number(replies) },
                            {
                                key: 'last',
                                header: t('discussions.last_post'),
                                cell: ({ lastPostAt, lastPostBy }) => (lastPostBy === null ? ago(lastPostAt) : `${ago(lastPostAt)} · ${lastPostBy.name}`),
                            },
                        ]}
                    />
                    {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => (page === 1 ? path : `${path}?page=${page}`)} /> : null}
                </>
            )}
        </CourseFrame>
    );
}
