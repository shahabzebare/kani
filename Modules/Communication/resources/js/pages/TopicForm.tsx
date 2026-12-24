import type { ReactNode } from 'react';

import { ButtonLink, CourseFrame, type CourseHeader } from '@/ui';

import { PostForm } from '../components/PostForm';
import { useCommunicationT } from '../components/words';

import '../components/communication.css';

interface TopicFormProps {
    readonly course: CourseHeader;
    readonly board: { readonly title: string; readonly url: string };
    readonly action: string;
    readonly maxFileBytes: number;
}

export default function TopicForm({ course, board, action, maxFileBytes }: TopicFormProps): ReactNode {
    const t = useCommunicationT();

    return (
        <CourseFrame course={course} title={t('discussions.new_topic')} trail={[{ label: board.title, href: board.url }]}>
            <div className="k-reading">
                <PostForm
                    title=""
                    action={action}
                    method="post"
                    label={t('communication.text')}
                    submitLabel={t('discussions.post')}
                    maxFileBytes={maxFileBytes}
                    cancel={
                        <ButtonLink variant="ghost" href={board.url} prefetch={false}>
                            {t('ui.cancel')}
                        </ButtonLink>
                    }
                />
            </div>
        </CourseFrame>
    );
}
