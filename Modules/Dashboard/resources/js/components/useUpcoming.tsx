import { joinFacts, useFormat } from '@/i18n';
import { Badge, type Status, type UpcomingItem } from '@/ui';

import type { AgendaRow } from './types';
import { useDashboardT } from './words';

const badges: Partial<Record<NonNullable<AgendaRow['status']>, Status>> = {
    overdue: 'overdue',
    submitted: 'submitted',
    graded: 'graded',
    missed: 'missing',
};

const moments = {
    due: { ahead: 'dashboard.due', past: 'dashboard.was_due' },
    opens: { ahead: 'dashboard.opens', past: 'dashboard.opened' },
    closes: { ahead: 'dashboard.closes', past: 'dashboard.closed' },
} as const;

/** Says in words what a deadline is. The date itself is on the calendar tile. */
export function useUpcoming(now: string): (row: AgendaRow) => UpcomingItem {
    const t = useDashboardT();
    const { deadline, number, time } = useFormat();

    return (row) => {
        const words = moments[row.moment];
        const detail = [t(Date.parse(row.at) < Date.parse(now) ? words.past : words.ahead, { time: time(row.at) })];

        if (row.status === 'overdue' && row.lateUntil !== null) {
            detail.push(t('dashboard.late_until', { date: deadline(row.lateUntil) }));
        }

        if (row.submitted !== null && row.students !== null) {
            detail.push(t('dashboard.handed_in', { submitted: number(row.submitted), students: number(row.students) }));
        }

        const status = row.status === null ? undefined : badges[row.status];

        return {
            key: row.key,
            href: row.url,
            title: row.title,
            courseCode: row.courseCode,
            at: row.at,
            detail: joinFacts(detail),
            ...(status === undefined ? {} : { status }),
            ...(row.isExtended ? { badge: <Badge tone="info">{t('dashboard.extended')}</Badge> } : {}),
            ...(row.status === 'in_progress' ? { badge: <Badge icon="clock">{t('dashboard.in_progress')}</Badge> } : {}),
            ...(row.isVisible ? {} : { badge: <Badge icon="lock">{t('ui.hidden')}</Badge> }),
        };
    };
}
