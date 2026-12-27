import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Select } from '@/ui';

import { quietDays } from './types';
import { useReportsT } from './words';

export function DaysSelect({ value, onChange }: { readonly value: number; readonly onChange: (days: number) => void }): ReactNode {
    const t = useReportsT();
    const { number } = useFormat();

    return (
        <Select
            label={t('reports.inactive.how_long')}
            value={String(value)}
            options={quietDays.map((days) => ({ value: String(days), label: t('reports.inactive.days', { days: number(days) }) }))}
            onChange={(event) => {
                onChange(Number(event.target.value));
            }}
        />
    );
}
