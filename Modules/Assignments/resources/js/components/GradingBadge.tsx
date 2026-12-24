import type { ReactNode } from 'react';

import { Badge, Row, StatusBadge } from '@/ui';

import type { GradingStatus } from './types';
import { useAssignmentT } from './words';

interface GradingBadgeProps {
    readonly status: GradingStatus;
    readonly isLate: boolean;
    readonly isResubmitted?: boolean;
    readonly isLocked?: boolean;
}

/** Where the work of one student stands. Late is never said with colour alone. */
export function GradingBadge({ status, isLate, isResubmitted = false, isLocked = false }: GradingBadgeProps): ReactNode {
    const t = useAssignmentT();

    return (
        <Row gap={1}>
            {status === 'graded' ? <StatusBadge status="graded" /> : null}
            {status === 'needs_grading' ? (
                <Badge tone={isLate ? 'warning' : 'info'} {...(isLate ? { icon: 'clock' } : {})}>
                    {t(isLate ? 'assignments.queue.late_needs_grading' : 'assignments.queue.needs_grading')}
                </Badge>
            ) : null}
            {status === 'draft' ? <Badge>{t('assignments.queue.draft')}</Badge> : null}
            {status === 'not_submitted' ? <Badge>{t('assignments.queue.not_submitted')}</Badge> : null}
            {isResubmitted ? <Badge tone="info">{t('assignments.queue.again')}</Badge> : null}
            {isLocked ? <Badge icon="lock">{t('assignments.queue.locked')}</Badge> : null}
        </Row>
    );
}
