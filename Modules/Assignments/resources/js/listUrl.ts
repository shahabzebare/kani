/** The address of a list. Leaves out what is empty or usual. */
export function listUrl(path: string, query: Readonly<Record<string, string | number | null>>, usual: Readonly<Record<string, string | number>> = {}): string {
    const kept = Object.entries(query).filter(([key, value]) => value !== null && value !== '' && value !== usual[key]);

    return kept.length === 0 ? path : `${path}?${new URLSearchParams(kept.map(([key, value]) => [key, String(value)])).toString()}`;
}
