import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { PageHeader, Row, Select, Stack } from '@/ui';

import { ExportLink } from './ExportLink';
import { ReportPicker } from './ReportPicker';
import type { ReportKind, Term, UnitReportProps } from './types';
import { useReportsT } from './words';

type UnitFrameProps = UnitReportProps & {
    readonly kind: ReportKind;
    readonly title: string;
    readonly exportUrl: string;
    readonly onUnit: (unit: number | null) => void;
    /** More filters, next to the unit. */
    readonly filters: ReactNode;
    readonly children: ReactNode;
};

/** The top of the reports over many courses. */
export function UnitFrame({ kind, title, reports, units, unit, exportUrl, onUnit, filters, children }: UnitFrameProps): ReactNode {
    const t = useReportsT();
    const top = Math.min(...units.map(({ depth }) => depth));

    return (
        <Stack>
            <Head title={title} />
            <PageHeader title={title} actions={<ExportLink href={exportUrl} />} />
            <ReportPicker current={kind} reports={reports} />
            <Row fields>
                <Select
                    label={t('reports.unit')}
                    value={String(unit ?? '')}
                    // Shows the tree inside a native select. The spaces sit at the start in both directions.
                    options={[{ value: '', label: t('reports.all_units') }, ...units.map(({ id, name, depth }) => ({ value: String(id), label: '\u00A0\u00A0\u00A0'.repeat(depth - top) + name }))]}
                    onChange={(event) => {
                        onUnit(event.target.value === '' ? null : Number(event.target.value));
                    }}
                />
                {filters}
            </Row>
            {children}
        </Stack>
    );
}

export function TermSelect({ terms, value, onChange }: { readonly terms: readonly Term[]; readonly value: number; readonly onChange: (term: number) => void }): ReactNode {
    const t = useReportsT();

    return (
        <Select
            label={t('reports.term')}
            value={String(value)}
            options={[...terms.map(({ id, name }) => ({ value: String(id), label: name })), { value: '0', label: t('reports.no_term') }]}
            onChange={(event) => {
                onChange(Number(event.target.value));
            }}
        />
    );
}
