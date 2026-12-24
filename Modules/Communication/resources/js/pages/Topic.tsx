import { router } from '@inertiajs/react';
import { Fragment, useEffect, useState, type ReactNode } from 'react';

import { Alert, Badge, Button, CourseFrame, Menu, Pagination, Row, type CourseHeader } from '@/ui';

import { ReplyForm } from '../components/ReplyForm';
import { TopicPost } from '../components/TopicPost';
import type { Pages, Post } from '../components/types';
import { useCommunicationT } from '../components/words';

import '../components/communication.css';

interface TopicProps {
    readonly course: CourseHeader;
    readonly board: { readonly title: string; readonly url: string };
    readonly topic: { readonly id: number; readonly title: string; readonly isPinned: boolean; readonly isLocked: boolean; readonly isFollowed: boolean };
    readonly opening: Post;
    readonly replies: readonly Post[];
    readonly pages: Pages;
    readonly canReply: boolean;
    readonly canModerate: boolean;
    readonly maxFileBytes: number;
}

/** One topic: the first post, the replies in the order they were written, and where to answer. */
export default function Topic({ course, board, topic, opening, replies, pages, canReply, canModerate, maxFileBytes }: TopicProps): ReactNode {
    const t = useCommunicationT();
    const path = `/topics/${topic.id}`;
    const [answering, setAnswering] = useState<Post | null>(null);
    const [firstNew] = useState(() => replies.find(({ isNew }) => isNew)?.id);

    useEffect(() => {
        if (firstNew !== undefined) {
            document.querySelector(`#post-${firstNew}`)?.scrollIntoView();
        }
    }, [firstNew]);

    const change = (part: 'pin' | 'lock' | 'follow', data: Readonly<Record<string, boolean>>): void => {
        router.put(`${path}/${part}`, data, { preserveScroll: true });
    };
    const answer = (post: Post): object =>
        canReply
            ? {
                  onReply: () => {
                      setAnswering(post);
                  },
              }
            : {};

    const form =
        canReply && answering !== null ? (
            <ReplyForm
                key={answering.id}
                action={`${path}/posts`}
                to={answering.id === opening.id ? null : answering}
                maxFileBytes={maxFileBytes}
                onClose={() => {
                    setAnswering(null);
                }}
            />
        ) : null;

    return (
        <CourseFrame
            course={course}
            title={topic.title}
            trail={[{ label: board.title, href: board.url }]}
            meta={
                <>
                    {topic.isPinned ? <Badge icon="flag">{t('discussions.pinned')}</Badge> : null}
                    {topic.isLocked ? <Badge icon="lock">{t('discussions.is_locked')}</Badge> : null}
                </>
            }
            actions={
                <Row gap={2}>
                    <Button
                        icon="bell"
                        aria-pressed={topic.isFollowed}
                        onClick={() => {
                            change('follow', { followed: !topic.isFollowed });
                        }}
                    >
                        {t(topic.isFollowed ? 'discussions.unfollow' : 'discussions.follow')}
                    </Button>
                    {canModerate ? (
                        <Menu
                            label={t('discussions.topic_actions')}
                            items={[
                                {
                                    key: 'pin',
                                    icon: 'flag',
                                    label: t(topic.isPinned ? 'discussions.unpin' : 'discussions.pin'),
                                    onSelect: () => {
                                        change('pin', { pinned: !topic.isPinned });
                                    },
                                },
                                {
                                    key: 'lock',
                                    icon: 'lock',
                                    label: t(topic.isLocked ? 'discussions.unlock' : 'discussions.lock'),
                                    onSelect: () => {
                                        change('lock', { locked: !topic.isLocked });
                                    },
                                },
                            ]}
                        />
                    ) : null}
                </Row>
            }
        >
            <div className="k-topic">
                <TopicPost post={opening} title={topic.title} maxFileBytes={maxFileBytes} {...answer(opening)} />
                {pages.total === 0 ? null : <h2 className="k-news__heading">{t.plural('discussions.reply_count', pages.total)}</h2>}
                {replies.map((post) => (
                    <Fragment key={post.id}>
                        <TopicPost post={post} maxFileBytes={maxFileBytes} {...answer(post)} />
                        {answering?.id === post.id ? form : null}
                    </Fragment>
                ))}
                {/* Page 1 needs its number too: without one, the page with the first new reply opens. */}
                {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => `${path}?page=${page}`} /> : null}
                {topic.isLocked ? <Alert icon="lock" title={t('discussions.locked_title')}>{t(canReply ? 'discussions.locked_staff' : 'discussions.locked')}</Alert> : null}
                {canReply && answering === null ? (
                    <Row>
                        <Button
                            variant="primary"
                            icon="message"
                            onClick={() => {
                                setAnswering(opening);
                            }}
                        >
                            {t('discussions.write_reply')}
                        </Button>
                    </Row>
                ) : null}
                {answering?.id === opening.id ? form : null}
            </div>
        </CourseFrame>
    );
}
