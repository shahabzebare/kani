export type SyncEntity = 'org_unit' | 'term' | 'user' | 'course' | 'membership';
export type SyncAction = (typeof actions)[number];
export type SyncStatus = 'queued' | 'running' | 'succeeded' | 'partial' | 'failed' | 'held_for_approval' | 'succeeded_without_removals';
export type SyncFailure =
    | 'unreachable'
    | 'key_refused'
    | 'bad_answer'
    | 'no_people'
    | 'no_courses'
    | 'no_members'
    | 'no_connector'
    | 'interrupted'
    | 'unexpected';

export const actions = ['created', 'updated', 'adopted', 'suspended', 'reactivated', 'source_added', 'source_removed'] as const;
export const entities: readonly SyncEntity[] = ['org_unit', 'term', 'user', 'course', 'membership'];

/** RunRowData on the server. */
export interface Run {
    readonly id: number;
    readonly status: SyncStatus;
    readonly trigger: 'schedule' | 'manual';
    readonly startedBy: string | null;
    readonly queuedAt: string;
    readonly finishedAt: string | null;
    readonly failure: SyncFailure | null;
    readonly counts: Readonly<Partial<Record<SyncEntity, Readonly<Partial<Record<SyncAction, number>>>>>>;
    readonly changeCount: number;
}

export interface Pages {
    readonly page: number;
    readonly perPage: number;
    readonly total: number;
}

export function isActive({ status }: Run): boolean {
    return status === 'queued' || status === 'running';
}

/** An address with a query, without the parts that have their usual value. */
export function listUrl(path: string, query: Readonly<Record<string, string | number | null>>): string {
    const kept = Object.entries(query).filter(([key, value]) => value !== null && value !== '' && !(key === 'page' && value === 1));

    return kept.length === 0 ? path : `${path}?${new URLSearchParams(kept.map(([key, value]) => [key, String(value)])).toString()}`;
}
