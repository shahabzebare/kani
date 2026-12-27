import { foldText } from '@/lib/search';

interface Numbered {
    readonly id: number;
    readonly username: string;
    readonly studentNumber: string | null;
}

/** Finds people by a pasted list of student numbers or usernames, and says which ones fit nobody. */
export function findNumbers(pasted: string, people: readonly Numbered[]): { readonly ids: readonly number[]; readonly missing: readonly string[] } {
    // A student number wins over somebody else's username that looks the same.
    const known = new Map([
        ...people.map(({ id, username }) => [foldText(username), id] as const),
        ...people.flatMap(({ id, studentNumber }) => (studentNumber === null ? [] : [[foldText(studentNumber), id] as const])),
    ]);
    const typed = [...new Set(pasted.split(/[\s,;،؛]+/u).filter((part) => part !== ''))];

    return {
        ids: typed.flatMap((part) => known.get(foldText(part)) ?? []),
        missing: typed.filter((part) => !known.has(foldText(part))),
    };
}
