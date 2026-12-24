import type { Part } from './types';

export function gradesUrl(courseId: number, path = ''): string {
    return `/courses/${courseId}/grades${path}`;
}

export function partUrl(courseId: number, { type, id }: Pick<Part, 'type' | 'id'>, path = ''): string {
    return gradesUrl(courseId, `/${type === 'item' ? 'columns' : 'categories'}/${id}${path}`);
}

/** The address of a list. Leaves out what is empty, and the first page. */
export function listUrl(path: string, query: Readonly<Record<string, string | number | boolean | null>>): string {
    const kept = Object.entries(query).filter(([key, value]) => value !== null && value !== '' && value !== false && !(key === 'page' && value === 1));

    return kept.length === 0 ? path : `${path}?${new URLSearchParams(kept.map(([key, value]) => [key, value === true ? '1' : String(value)])).toString()}`;
}
