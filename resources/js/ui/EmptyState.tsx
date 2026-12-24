import type { ReactNode } from 'react';

import { Row } from './Layout';
import { LogoMark } from './Logo';

import './feedback.css';

interface EmptyStateProps {
    /** What is missing: "No assignments yet". */
    readonly title: string;
    /** h1 when nothing else is on the page. */
    readonly heading?: 'h1' | 'h2';
    /** The next step, or a reassurance. */
    readonly children: ReactNode;
    readonly actions?: ReactNode;
}

export function EmptyState({ title, heading: Heading = 'h2', children, actions }: EmptyStateProps): ReactNode {
    return (
        <div className="k-empty">
            <LogoMark className="k-empty__art" />
            <Heading className="k-empty__title">{title}</Heading>
            <p className="k-empty__text">{children}</p>
            {actions === undefined ? null : <Row>{actions}</Row>}
        </div>
    );
}
