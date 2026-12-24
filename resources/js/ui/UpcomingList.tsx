import type { ReactNode } from 'react';

import { useFormat, type DateInput } from '@/i18n';

import { AppLink } from './AppLink';
import { StatusBadge, type Status } from './Badge';
import { Card, Code } from './Layout';

import './course.css';

export interface UpcomingItem {
    readonly key: string;
    readonly href: string;
    readonly title: string;
    readonly courseCode: string;
    readonly at: DateInput;
    /** "Due 23:59" */
    readonly detail: string;
    readonly status?: Status;
    /** Such as "Hidden". */
    readonly badge?: ReactNode;
}

interface UpcomingListProps {
    readonly title: string;
    readonly items: readonly UpcomingItem[];
    readonly action?: ReactNode;
}

/** Deadlines, soonest first, overdue ones on top. */
export function UpcomingList({ title, items, action }: UpcomingListProps): ReactNode {
    const { dayTile } = useFormat();

    return (
        <Card title={title} action={action} flush>
            {items.map((item) => {
                const { day, month } = dayTile(item.at);

                return (
                    <AppLink key={item.key} className="k-due" href={item.href}>
                        <span className="k-due__date">
                            {day}
                            <small>{month}</small>
                        </span>
                        <span className="k-due__body">
                            <span className="k-due__line">
                                <span className="k-due__title">{item.title}</span>
                                {item.status === undefined ? null : <StatusBadge status={item.status} />}
                                {item.badge}
                            </span>
                            <span className="k-due__meta">
                                <Code>{item.courseCode}</Code> · {item.detail}
                            </span>
                        </span>
                    </AppLink>
                );
            })}
        </Card>
    );
}
