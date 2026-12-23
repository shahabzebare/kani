import type { ReactNode } from 'react';

import { Badge, ButtonLink, CourseFrame, Prose } from '@/ui';

import type { ItemPageProps } from './types';
import { useCourseT } from './words';

import './item.css';

/** The frame around one opened page, file or video. */
export function ItemPage({ course, item, editUrl, children }: ItemPageProps & { readonly children: ReactNode }): ReactNode {
    const t = useCourseT();

    return (
        <CourseFrame
            course={course}
            title={item.title}
            meta={item.isVisible ? null : <Badge icon="lock">{t('ui.hidden')}</Badge>}
            actions={
                editUrl === null ? null : (
                    <ButtonLink icon="edit" href={editUrl} prefetch={false}>
                        {t('ui.edit')}
                    </ButtonLink>
                )
            }
        >
            {item.description === null ? null : <Prose html={item.description} />}
            {children}
        </CourseFrame>
    );
}
