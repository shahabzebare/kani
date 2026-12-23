import type { SelectOption } from '@/ui';

import type { OrgUnit, Term } from './types';

/** Shows the tree inside a native select. The spaces sit at the start in both directions. */
export function unitOptions(units: readonly OrgUnit[]): readonly SelectOption[] {
    const top = Math.min(...units.map(({ depth }) => depth));

    return units.map(({ id, name, depth }) => ({ value: String(id), label: '\u00A0\u00A0\u00A0'.repeat(depth - top) + name }));
}

export function termOptions(terms: readonly Term[]): readonly SelectOption[] {
    return terms.map(({ id, name }) => ({ value: String(id), label: name }));
}

/** The number in a select's value, or null for its empty option. */
export function idFrom(value: string): number | null {
    return value === '' ? null : Number(value);
}
