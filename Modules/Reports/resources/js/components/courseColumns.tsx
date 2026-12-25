import { AppLink, Code, type Column } from '@/ui';

import type { ReportsWords } from './words';

export interface CourseRow {
    readonly id: number;
    readonly code: string;
    readonly title: string;
    /** The same report about this course. */
    readonly url: string;
}

export function courseColumns<Line extends CourseRow>(t: ReportsWords): readonly [Column<Line>, Column<Line>] {
    return [
        {
            key: 'course',
            header: t('reports.course'),
            cell: ({ title, url }) => (
                <AppLink href={url}>
                    <bdi>{title}</bdi>
                </AppLink>
            ),
        },
        { key: 'code', header: t('reports.code'), cell: ({ code }) => <Code>{code}</Code> },
    ];
}
