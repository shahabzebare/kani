import type { ReactNode } from 'react';

import { Select } from '@/ui';

import type { UnitOption } from './uploadTypes';
import { useSisT } from './words';

interface UnitSelectProps {
    readonly units: readonly UnitOption[];
    readonly value: number | null;
    readonly error?: string | undefined;
    readonly onChange: (unitId: number | null) => void;
}

/** Where new accounts go when their row names no unit. */
export function UnitSelect({ units, value, error, onChange }: UnitSelectProps): ReactNode {
    const t = useSisT();
    const top = Math.min(...units.map(({ depth }) => depth));

    return (
        <Select
            wide
            label={t('sis.upload.default_unit')}
            hint={t('sis.upload.default_unit_hint')}
            value={value ?? ''}
            options={[
                { value: '', label: t('sis.upload.default_unit_none') },
                ...units.map(({ id, name, depth }) => ({ value: String(id), label: '\u00A0\u00A0\u00A0'.repeat(depth - top) + name })),
            ]}
            error={error}
            onChange={(event) => {
                onChange(event.target.value === '' ? null : Number(event.target.value));
            }}
        />
    );
}
