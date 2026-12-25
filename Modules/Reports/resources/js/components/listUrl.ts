/** The address of a list. Leaves out what is empty, and the first page. */
export function listUrl(path: string, query: Readonly<Record<string, string | number | null>>): string {
    const kept = Object.entries(query).filter(([key, value]) => value !== null && value !== '' && !(key === 'page' && value === 1));

    return kept.length === 0 ? path : `${path}?${new URLSearchParams(kept.map(([key, value]) => [key, String(value)])).toString()}`;
}
