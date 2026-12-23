import type { SelectOption } from '@/ui';

import type { Unit } from './types';

/** Shows the tree inside a native select. The spaces sit at the start in both directions. */
export function unitOptions(units: readonly Unit[]): SelectOption[] {
    const top = Math.min(...units.map((unit) => unit.depth));

    return units.map((unit) => ({ value: String(unit.id), label: '\u00A0\u00A0\u00A0'.repeat(unit.depth - top) + unit.name }));
}

/** The number in a select's value, or null for its empty option. */
export function unitId(value: string): number | null {
    return value === '' ? null : Number(value);
}
