import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useT } from '@/i18n';

import { Alert } from './Alert';
import { Badge } from './Badge';
import { Breadcrumbs, type Crumb } from './Breadcrumbs';
import { Code, PageHeader, Row, Stack } from './Layout';
import { TabNav } from './Tabs';

/** CourseHeaderData on the server. */
export interface CourseHeader {
    readonly id: number;
    readonly code: string;
    readonly title: string;
    readonly url: string;
    readonly isVisible: boolean;
    readonly isArchived: boolean;
    readonly tabs: readonly { readonly key: string; readonly label: string; readonly url: string }[];
}

interface CourseFrameProps {
    readonly course: CourseHeader;
    readonly actions?: ReactNode;
    readonly meta?: ReactNode;
    readonly children: ReactNode;
}

type Place =
    | {
          /** The key of the course tab this page is. */
          readonly tab: string;
      }
    | {
          /** The title of a page one step inside the course, such as an assignment. */
          readonly title: string;
          /** The pages between the course and this one, such as the discussion of a topic. */
          readonly trail?: readonly Crumb[];
      };

/** The top of every page inside a course. */
export function CourseFrame({ course, actions, meta, children, ...place }: CourseFrameProps & Place): ReactNode {
    const t = useT();
    const inside = 'title' in place;

    return (
        <Stack>
            <Head title={inside ? place.title : course.title} />
            {inside ? <Breadcrumbs trail={[{ label: course.code, href: course.url }, ...(place.trail ?? [])]} current={place.title} /> : null}
            <PageHeader
                title={inside ? place.title : course.title}
                meta={
                    <Row gap={2}>
                        {inside ? null : <Code>{course.code}</Code>}
                        {meta}
                        {course.isVisible ? null : <Badge icon="lock">{t('ui.hidden')}</Badge>}
                    </Row>
                }
                actions={actions}
            />
            {inside ? null : (
                <TabNav label={t('ui.course_parts')} current={place.tab} items={course.tabs.map(({ key, label, url }) => ({ key, label, href: url }))} />
            )}
            {course.isArchived ? (
                <Alert icon="lock" title={t('ui.course_archived')}>
                    {t('ui.course_archived_text')}
                </Alert>
            ) : null}
            {children}
        </Stack>
    );
}
