import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { FilterChips } from '@/ui';

import type { ReportKind, ReportLink } from './types';
import { useReportsT } from './words';

/** Goes from one report to another. Shows only those that the reader may open. */
export function ReportPicker({ current, reports }: { readonly current: ReportKind; readonly reports: readonly ReportLink[] }): ReactNode {
    const t = useReportsT();

    return (
        <FilterChips
            label={t('reports.choose')}
            value={current}
            options={reports.map(({ kind }) => ({ value: kind, label: t(`reports.kind.${kind}`) }))}
            onChange={(kind) => {
                const report = reports.find((one) => one.kind === kind);

                if (report !== undefined) {
                    router.visit(report.url);
                }
            }}
        />
    );
}
