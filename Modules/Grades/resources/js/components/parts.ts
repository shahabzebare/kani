import type { SelectOption } from '@/ui';

import { isCategory, type CategoryPart, type Gradebook, type Part } from './types';
import type { GradesWords } from './words';

/** The deepest a category can be: categories inside categories inside the course. */
const deepest = 2;

export function root({ parts }: Gradebook): CategoryPart {
    const found = parts.find((part): part is CategoryPart => part.type === 'category' && part.parentId === null);

    if (found === undefined) {
        throw new Error('A gradebook always has a course total.');
    }

    return found;
}

export function childrenOf({ parts }: Gradebook, { id }: CategoryPart): readonly Part[] {
    return parts.filter(({ parentId }) => parentId === id);
}

/** The part itself and everything in it. The parts of a category follow it directly. */
export function within({ parts }: Gradebook, part: Part): readonly Part[] {
    const start = parts.indexOf(part);
    const next = parts.findIndex(({ depth }, index) => index > start && depth <= part.depth);

    return part.type === 'item' ? [part] : parts.slice(start, next === -1 ? undefined : next);
}

function indented({ title, depth }: Part): string {
    return `${'   '.repeat(Math.max(0, depth - 1))}${title}`;
}

export function categoryOptions({ parts }: Gradebook, t: GradesWords, not: readonly Part[] = [], forCategory = false): readonly SelectOption[] {
    return parts
        .filter(isCategory)
        .filter((part) => !not.includes(part) && !(forCategory && part.depth >= deepest))
        .map((part) => ({ value: String(part.id), label: part.parentId === null ? t('grades.no_category') : indented(part) }));
}

export function partOptions({ parts }: Gradebook, t: GradesWords): readonly SelectOption[] {
    return parts.map((part) => ({ value: `${part.type}${part.id}`, label: part.parentId === null ? t('grades.release.everything') : indented(part) }));
}
