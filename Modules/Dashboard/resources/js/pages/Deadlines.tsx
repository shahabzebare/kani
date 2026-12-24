import { Head, router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { EmptyState, FilterChips, PageHeader, Pagination, Stack, UpcomingList } from '@/ui';

import type { AgendaRow } from '../components/types';
import { useUpcoming } from '../components/useUpcoming';
import { useDashboardT } from '../components/words';

const views = ['overdue', 'week', 'month', 'all', 'past'] as const;
const week = 7 * 24 * 60 * 60 * 1000;

type View = (typeof views)[number];
type Group = 'overdue' | 'week' | 'later' | 'past';

interface DeadlinesProps {
    readonly now: string;
    readonly view: View;
    readonly rows: readonly AgendaRow[];
    readonly counts: { readonly overdue: number; readonly week: number; readonly month: number };
    readonly pages: { readonly page: number; readonly perPage: number; readonly total: number };
}

function address(view: View, page = 1): string {
    const query = new URLSearchParams({ ...(view === 'all' ? {} : { view }), ...(page === 1 ? {} : { page: String(page) }) }).toString();

    return query === '' ? '/deadlines' : `/deadlines?${query}`;
}

function groupOf(row: AgendaRow, view: View, now: number): Group {
    if (view === 'past') {
        return 'past';
    }

    if (row.status === 'overdue') {
        return 'overdue';
    }

    return Date.parse(row.at) <= now + week ? 'week' : 'later';
}

/** Every date of all courses, for those who study and those who teach. */
export default function Deadlines({ now, view, rows, counts, pages }: DeadlinesProps): ReactNode {
    const t = useDashboardT();
    const { number } = useFormat();
    const upcoming = useUpcoming(now);
    const groups = (['overdue', 'week', 'later', 'past'] as const)
        .map((group) => ({ group, items: rows.filter((row) => groupOf(row, view, Date.parse(now)) === group).map(upcoming) }))
        .filter(({ items }) => items.length > 0);

    const label = (name: View): string =>
        name === 'all' || name === 'past' ? t(`dashboard.deadlines.${name}`) : t('dashboard.deadlines.count', { view: t(`dashboard.deadlines.${name}`), count: number(counts[name]) });

    return (
        <Stack>
            <Head title={t('dashboard.deadlines.title')} />
            <PageHeader title={t('dashboard.deadlines.title')} />
            <FilterChips
                label={t('dashboard.deadlines.show')}
                value={view}
                options={views.map((value) => ({ value, label: label(value) }))}
                onChange={(next) => {
                    router.visit(address(next), { preserveScroll: true });
                }}
            />
            {groups.length === 0 ? (
                <EmptyState title={t(view === 'overdue' ? 'dashboard.deadlines.none_overdue' : 'dashboard.deadlines.none')}>{t('dashboard.deadlines.none_text')}</EmptyState>
            ) : null}
            {groups.map(({ group, items }) => (
                <UpcomingList key={group} title={t(`dashboard.deadlines.${group}`)} items={items} />
            ))}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => address(view, page)} /> : null}
        </Stack>
    );
}
