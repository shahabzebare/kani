import type { ReactNode } from 'react';

import { AppLink } from './AppLink';
import { ActivityText } from './Course';

import './course.css';

interface ListLinkProps {
    readonly href: string;
    readonly title: string;
    readonly meta: string;
    /** Such as a badge, at the end of the line. */
    readonly children?: ReactNode;
}

/** One line of a list where the whole line is a link. Put them into a flush Card. */
export function ListLink({ href, title, meta, children }: ListLinkProps): ReactNode {
    return (
        <AppLink className="k-activity" href={href}>
            <ActivityText title={title} meta={meta} />
            {children}
        </AppLink>
    );
}
