import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { AppLink, Badge, ButtonLink, CourseFrame, DataTable, EmptyState, Row, type CourseHeader } from '@/ui';

import { NewPosts } from '../components/NewPosts';
import type { BoardRow } from '../components/types';
import { useAgo } from '../components/useAgo';
import { useCommunicationT } from '../components/words';

interface DiscussionsProps {
    readonly course: CourseHeader;
    readonly boards: readonly BoardRow[];
    readonly canAdd: boolean;
}

/** Every discussion of a course. */
export default function Discussions({ course, boards, canAdd }: DiscussionsProps): ReactNode {
    const t = useCommunicationT();
    const { number } = useFormat();
    const ago = useAgo();

    return (
        <CourseFrame course={course} tab="discussions">
            {boards.length === 0 ? (
                <EmptyState
                    title={t('discussions.empty')}
                    actions={
                        canAdd ? (
                            <ButtonLink variant="primary" icon="plus" href={`${course.url}?mode=edit`}>
                                {t('discussions.add')}
                            </ButtonLink>
                        ) : undefined
                    }
                >
                    {t(canAdd ? 'discussions.empty_teacher' : 'discussions.empty_text')}
                </EmptyState>
            ) : (
                <DataTable
                    cards
                    caption={t('discussions.title')}
                    rows={boards}
                    rowKey={({ id }) => id}
                    columns={[
                        {
                            key: 'title',
                            header: t('discussions.type.label'),
                            cell: ({ title, url, isVisible, newPosts }) => (
                                <Row gap={2}>
                                    <AppLink href={url} prefetch={false}>
                                        <bdi>{title}</bdi>
                                    </AppLink>
                                    <NewPosts count={newPosts} />
                                    {isVisible ? null : <Badge icon="lock">{t('ui.hidden')}</Badge>}
                                </Row>
                            ),
                        },
                        { key: 'topics', header: t('discussions.topics'), kind: 'number', cell: ({ topics }) => number(topics) },
                        { key: 'last', header: t('discussions.last_post'), cell: ({ lastPostAt }) => (lastPostAt === null ? '—' : ago(lastPostAt)) },
                    ]}
                />
            )}
        </CourseFrame>
    );
}
