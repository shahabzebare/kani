import { useEffect, useRef, type ReactNode } from 'react';

import { Card } from '@/ui';

import { PostForm } from './PostForm';
import type { Post } from './types';
import { useCommunicationT } from './words';

interface ReplyFormProps {
    readonly action: string;
    /** The reply it answers. Null for the topic itself. */
    readonly to: Post | null;
    readonly maxFileBytes: number;
    readonly onClose: () => void;
}

export function ReplyForm({ action, to, maxFileBytes, onClose }: ReplyFormProps): ReactNode {
    const t = useCommunicationT();
    const form = useRef<HTMLDivElement>(null);

    // It can open far from the button that was pressed.
    useEffect(() => {
        form.current?.scrollIntoView({ block: 'nearest' });
    }, []);

    return (
        <div ref={form}>
            <Card title={to === null ? t('discussions.write_reply') : t('discussions.replying_to', { name: to.author?.name ?? t('communication.unknown_person') })}>
                <PostForm
                    action={action}
                    method="post"
                    label={t('discussions.your_reply')}
                    submitLabel={t('discussions.post')}
                    maxFileBytes={maxFileBytes}
                    replyTo={to?.id ?? null}
                    onDone={onClose}
                    onCancel={onClose}
                />
            </Card>
        </div>
    );
}
