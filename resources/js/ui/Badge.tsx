import type { ReactNode } from 'react';

import { useT } from '@/i18n';
import { cx } from '@/lib/cx';

import { Icon, type IconName } from './Icon';

import './badge.css';

export type BadgeTone = 'neutral' | 'info' | 'success' | 'warning' | 'danger' | 'accent';

interface BadgeProps {
    /** `accent` is only for "New" and unread counts. */
    readonly tone?: BadgeTone;
    readonly icon?: IconName;
    readonly children: ReactNode;
}

export function Badge({ tone = 'neutral', icon, children }: BadgeProps): ReactNode {
    return (
        <span className={cx('k-badge', tone !== 'neutral' && `k-badge--${tone}`)}>
            {icon === undefined ? null : <Icon name={icon} size="sm" />}
            {children}
        </span>
    );
}

/** One word, tone and icon per state, so the same state looks the same on every page. */
const statuses = {
    draft: { tone: 'neutral' },
    submitted: { tone: 'info', icon: 'check' },
    graded: { tone: 'success', icon: 'check' },
    returned: { tone: 'info', icon: 'message' },
    done: { tone: 'success', icon: 'check' },
    due_soon: { tone: 'warning', icon: 'clock' },
    late: { tone: 'warning' },
    overdue: { tone: 'warning', icon: 'warning' },
    missing: { tone: 'danger', icon: 'error' },
    closed: { tone: 'neutral' },
    new: { tone: 'accent' },
} as const satisfies Record<string, { readonly tone: BadgeTone; readonly icon?: IconName }>;

export type Status = keyof typeof statuses;

export function StatusBadge({ status }: { readonly status: Status }): ReactNode {
    const t = useT();
    const look: { readonly tone: BadgeTone; readonly icon?: IconName } = statuses[status];

    return <Badge {...look}>{t(`status.${status}`)}</Badge>;
}
