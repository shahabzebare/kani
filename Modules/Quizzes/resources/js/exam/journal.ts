import type { Answer } from '@/ui';

export interface JournalEntry {
    /** The save that would carry this answer at the earliest. The server has it when it knows a save as new as this. */
    readonly seq: number;
    readonly answer: Answer | null;
}

export type JournalEntries = Readonly<Record<number, JournalEntry>>;

/** Keeps answers on this device, for when the browser closes before they are sent. */
export interface Journal {
    readonly read: () => Promise<JournalEntries>;
    readonly write: (entries: JournalEntries) => void;
    readonly clear: () => void;
}

interface Row {
    readonly id: number;
    readonly at: number;
    readonly entries: JournalEntries;
}

const store = 'attempts';
/** Computers in exam halls are shared, so nothing stays for long. */
const keepMs = 3 * 24 * 60 * 60 * 1000;

function result<Value>(request: IDBRequest<Value>): Promise<Value> {
    return new Promise((resolve, reject) => {
        request.addEventListener('success', () => {
            resolve(request.result);
        });
        request.addEventListener('error', () => {
            reject(request.error ?? new Error('IndexedDB failed'));
        });
    });
}

async function openStore(): Promise<IDBDatabase> {
    const request = indexedDB.open('kani-exam', 1);
    request.addEventListener('upgradeneeded', () => {
        request.result.createObjectStore(store, { keyPath: 'id' });
    });

    return result(request);
}

function isRow(value: unknown): value is Row {
    return typeof value === 'object' && value !== null && 'entries' in value && 'at' in value;
}

export function createJournal(attemptId: number): Journal {
    let database: Promise<IDBDatabase> | null = null;
    let waiting: JournalEntries | null = null;
    let isWriting = false;

    /** Without IndexedDB, as in some private windows, the exam works on without a journal. */
    const request = async <Value>(mode: IDBTransactionMode, work: (rows: IDBObjectStore) => IDBRequest<Value>): Promise<Value | null> => {
        try {
            database ??= openStore();

            return await result(work((await database).transaction(store, mode).objectStore(store)));
        } catch {
            return null;
        }
    };

    const drain = async (): Promise<void> => {
        isWriting = true;

        while (waiting !== null) {
            const row: Row = { id: attemptId, at: Date.now(), entries: waiting };
            waiting = null;
            // One after the other: only the newest state matters.
            // oxlint-disable-next-line no-await-in-loop
            await request('readwrite', (rows) => rows.put(row));
        }

        isWriting = false;
    };

    return {
        read: async () => {
            const rows: readonly unknown[] = (await request('readonly', (all) => all.getAll())) ?? [];
            const known = rows.filter(isRow);

            for (const { id } of known.filter(({ at }) => at < Date.now() - keepMs)) {
                void request('readwrite', (all) => all.delete(id));
            }

            return known.find(({ id }) => id === attemptId)?.entries ?? {};
        },
        write: (entries) => {
            waiting = entries;

            if (!isWriting) {
                void drain();
            }
        },
        clear: () => {
            waiting = null;
            void request('readwrite', (rows) => rows.delete(attemptId));
        },
    };
}
