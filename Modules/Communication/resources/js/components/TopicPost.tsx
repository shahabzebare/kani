import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { ConfirmDialog, DiscussionPost, FileList, Menu, Prose, StatusBadge, type MenuItem } from '@/ui';

import { PostForm } from './PostForm';
import type { Post } from './types';
import { useAgo } from './useAgo';
import { useCommunicationT } from './words';

interface TopicPostProps {
    readonly post: Post;
    /** The topic's title, for its first post only. */
    readonly title?: string;
    readonly maxFileBytes: number;
    readonly onReply?: () => void;
}

/** One post, with what this person may do to it. */
export function TopicPost({ post, title, maxFileBytes, onReply }: TopicPostProps): ReactNode {
    const t = useCommunicationT();
    const { deadline } = useFormat();
    const ago = useAgo();
    const [mode, setMode] = useState<'read' | 'edit' | 'delete'>('read');
    const { id, author, body, replyTo, editedAt } = post;
    const name = author?.name ?? t('communication.unknown_person');
    const action = `/posts/${id}`;
    const read = (): void => {
        setMode('read');
    };

    const items: readonly MenuItem[] = [
        ...(post.canEdit
            ? [
                  {
                      key: 'edit',
                      icon: 'edit',
                      label: t('ui.edit'),
                      onSelect: () => {
                          setMode('edit');
                      },
                  } as const,
              ]
            : []),
        ...(post.canDelete
            ? [
                  {
                      key: 'delete',
                      icon: 'trash',
                      danger: true,
                      label: t('communication.delete'),
                      onSelect: () => {
                          setMode('delete');
                      },
                  } as const,
              ]
            : []),
    ];

    return (
        <>
            <DiscussionPost
                id={`post-${id}`}
                author={{ name, initials: author?.initials ?? '?', teacher: post.isTeacher }}
                time={ago(post.createdAt)}
                reply={title === undefined}
                badge={post.isNew ? <StatusBadge status="new" /> : null}
                menu={items.length === 0 ? null : <Menu label={t('discussions.actions_for', { name })} items={items} />}
                {...(replyTo === null
                    ? {}
                    : { quote: { title: t('discussions.replying_to', { name: replyTo.author }), text: replyTo.excerpt ?? t('discussions.removed') } })}
                {...(onReply === undefined || body === null || mode === 'edit' ? {} : { onReply })}
            >
                {mode === 'edit' && body !== null ? (
                    <PostForm
                        action={action}
                        method="put"
                        label={t('communication.text')}
                        submitLabel={t('ui.save')}
                        maxFileBytes={maxFileBytes}
                        body={body}
                        files={post.files}
                        {...(title === undefined ? {} : { title })}
                        onDone={read}
                        onCancel={read}
                    />
                ) : (
                    <>
                        {body === null ? <p className="k-post__removed">{t('discussions.removed')}</p> : <Prose html={body} />}
                        {post.files.length === 0 ? null : <FileList files={post.files} />}
                        {editedAt === null || body === null ? null : <p className="k-post__time">{t('communication.edited_at', { time: deadline(editedAt) })}</p>}
                    </>
                )}
            </DiscussionPost>
            <ConfirmDialog
                destructive
                open={mode === 'delete'}
                onClose={read}
                title={t(title === undefined ? 'discussions.delete_post' : 'discussions.delete_topic')}
                description={t(title === undefined ? 'discussions.delete_post_text' : 'discussions.delete_topic_text')}
                confirmLabel={t('communication.delete')}
                onConfirm={() => {
                    read();
                    router.delete(action, { preserveScroll: true });
                }}
            />
        </>
    );
}
