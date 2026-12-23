import type { Answer } from '@/ui';

import type { Journal, JournalEntry } from './journal';
import type { AttemptPage, PaperQuestion, Reply, SaveReply, Send } from './types';

/**
 * saved: the server has everything. waiting: something will be sent soon. saving: it is on its way. offline: the server
 * can't be reached. outside: this is not the exam network. stale: another page took over. submitting, submitted.
 */
export type ExamStatus = 'saved' | 'waiting' | 'saving' | 'offline' | 'outside' | 'stale' | 'submitting' | 'submitted';

export interface ExamState {
    readonly status: ExamStatus;
    /** Sending failed at least once and is being repeated. */
    readonly isRetrying: boolean;
    readonly page: number;
    /** The server is asked for the next page of a quiz in a fixed order. */
    readonly isMoving: boolean;
    readonly questions: readonly PaperQuestion[];
    readonly answers: Readonly<Record<number, Answer | null>>;
    readonly flags: ReadonlySet<number>;
    /** Answers the server could not use. The student has to give them again. */
    readonly refused: readonly number[];
    /** From the newest reply, for the timer. */
    readonly clock: { readonly deadline: number; readonly serverNow: number };
}

export interface ExamSession {
    readonly getState: () => ExamState;
    readonly subscribe: (listener: () => void) => () => void;
    /** Starts sending, and takes back what a closed browser left on this device. Returns what stops it. */
    readonly start: () => () => void;
    /** "isTyping" waits longer, because more letters are coming. */
    readonly answer: (position: number, answer: Answer | null, isTyping: boolean) => void;
    readonly flag: (position: number, isFlagged: boolean) => void;
    readonly goTo: (page: number) => void;
    /** Sends now what waits. "isLast" when the page may disappear. */
    readonly flush: (isLast?: boolean) => void;
    readonly submit: (by: 'student' | 'timer') => void;
}

const delays = { choice: 2000, typing: 10_000, quiet: 60_000, outside: 10_000, slow: 2000, longestRetry: 15_000 } as const;

interface Parts {
    readonly attempt: AttemptPage;
    readonly send: Send;
    readonly journal: Journal;
    /** 0 to 1. Spreads the requests of a full hall. */
    readonly random?: () => number;
}

/** What one request carried. */
interface Sent {
    readonly number: number;
    readonly positions: readonly number[];
    readonly flags: readonly number[];
    readonly isMoving: boolean;
}

/** A keyboard can send half a character, which is not valid in JSON and would make the server refuse the whole save. */
function wellFormed(answer: Answer | null): Answer | null {
    return answer !== null && 'text' in answer ? { text: answer.text.replace(/\p{Surrogate}/gu, '') } : answer;
}

/**
 * Everything the attempt page has to keep, and the rules for sending it. No React in here.
 *
 * One request runs at a time. Each gets a higher number than the last, also when it repeats one. An answer counts as
 * sent only when the server confirmed a request that carried it, and stays in the journal until the attempt is over.
 */
export function createSession({ attempt, send, journal, random = Math.random }: Parts): ExamSession {
    const known = Object.entries(attempt.answers).map(([position, { seq, value }]) => [Number(position), { seq, answer: value }] as const);
    const entries = new Map<number, JournalEntry>(known);
    const unsent = new Set<number>();
    /** With the number of the request that carries the flag at the earliest. */
    const unsentFlags = new Map<number, number>();
    const listeners = new Set<() => void>();
    let seq = attempt.seq;
    let confirmed = attempt.seq;
    let needsAll = false;
    let submitBy: 'student' | 'timer' | null = null;
    let failures = 0;
    let isRunning = false;
    let isStopped = true;
    let timer: ReturnType<typeof setTimeout> | undefined;
    let dueAt = Infinity;
    let state: ExamState = {
        status: 'saved',
        isRetrying: false,
        page: attempt.page,
        isMoving: false,
        questions: attempt.questions,
        answers: Object.fromEntries(known.map(([position, { answer }]) => [position, answer])),
        flags: new Set(attempt.flags),
        refused: [],
        clock: { deadline: attempt.deadline, serverNow: attempt.now },
    };

    const change = (next: Partial<ExamState>): void => {
        state = { ...state, ...next };
        for (const listener of listeners) {
            listener();
        }
    };

    const isOver = (): boolean => state.status === 'stale' || state.status === 'submitted';
    const hasUnsent = (): boolean => unsent.size > 0 || unsentFlags.size > 0;

    const plan = (delay: number): void => {
        const at = Date.now() + delay;

        if (isStopped || isOver() || at >= dueAt) {
            return;
        }

        clearTimeout(timer);
        dueAt = at;
        timer = setTimeout(() => {
            dueAt = Infinity;
            void run(false);
        }, delay);
    };

    const planNext = (): void => {
        if (submitBy !== null || state.isMoving) {
            plan(0);
        } else {
            // Also without news from the student: the reply tells about a new deadline, or that the attempt is over.
            plan(hasUnsent() ? delays.choice : delays.quiet * (0.75 + random() / 2));
        }
    };

    const saved = (reply: SaveReply, { number, positions, flags, isMoving }: Sent): void => {
        failures = 0;
        confirmed = reply.seq;
        needsAll = false;

        for (const position of positions) {
            // A newer answer may have come while this one was on its way.
            if ((entries.get(position)?.seq ?? 0) <= number) {
                unsent.delete(position);
            }
        }

        for (const position of flags) {
            if ((unsentFlags.get(position) ?? 0) <= number) {
                unsentFlags.delete(position);
            }
        }

        change({
            status: submitBy === null ? (hasUnsent() ? 'waiting' : 'saved') : 'submitting',
            isRetrying: false,
            refused: [...new Set([...state.refused.filter((position) => !positions.includes(position)), ...reply.refused])],
            clock: { deadline: reply.deadline, serverNow: reply.now },
            ...(isMoving ? { isMoving: false, page: reply.page, questions: reply.questions } : {}),
        });
        planNext();
    };

    const failed = (status: 'offline' | 'outside'): void => {
        failures += 1;
        change({ status: submitBy === null ? status : 'submitting', isRetrying: true });
        plan(status === 'outside' ? delays.outside : Math.min(delays.longestRetry, 1000 * 2 ** failures) * (0.5 + random() / 2));
    };

    const handle = (reply: Reply, sent: Sent): void => {
        switch (reply?.status) {
            case 'submitted':
                journal.clear();
                change({ status: 'submitted', isRetrying: false });
                break;
            case 'ok':
                saved(reply, sent);
                break;
            case 'duplicate':
                // Another request was faster. Nothing of this one was stored.
                seq = Math.max(seq, reply.seq);
                plan(0);
                break;
            case 'resync':
                needsAll = true;
                plan(0);
                break;
            case 'closed':
            case 'late':
                // The server keeps answers that come now for the teacher.
                submitBy ??= 'timer';
                plan(0);
                break;
            case 'stale':
                change({ status: 'stale', isMoving: false });
                break;
            case 'slow':
                plan(delays.slow);
                break;
            case 'network':
                failed('outside');
                break;
            case undefined:
                failed('offline');
                break;
        }
    };

    const run = async (isLast: boolean): Promise<void> => {
        if (isRunning || isOver()) {
            return;
        }

        clearTimeout(timer);
        dueAt = Infinity;
        isRunning = true;
        seq += 1;

        const isSubmit = submitBy !== null;
        const isFull = isSubmit || needsAll;
        const sent: Sent = {
            number: seq,
            positions: isFull ? [...entries.keys()] : [...unsent],
            flags: isFull ? [...new Set([...state.flags, ...unsentFlags.keys()])] : [...unsentFlags.keys()],
            isMoving: state.isMoving,
        };

        if (isSubmit) {
            change({ status: 'submitting' });
        } else if (sent.positions.length + sent.flags.length > 0 && failures === 0) {
            change({ status: 'saving' });
        }

        const reply = await send(
            isSubmit ? 'submit' : 'save',
            {
                seq: sent.number,
                base: confirmed,
                full: isFull,
                page: sent.isMoving ? state.page + 1 : state.page,
                answers: Object.fromEntries(sent.positions.map((position) => [position, entries.get(position)?.answer ?? null])),
                flags: Object.fromEntries(sent.flags.map((position) => [position, state.flags.has(position)])),
                ...(sent.isMoving ? { wantsQuestions: true } : {}),
                ...(submitBy === 'timer' ? { isTimer: true } : {}),
            },
            isLast,
        );

        isRunning = false;
        handle(reply, sent);
    };

    const flush = (isLast = false): void => {
        if (hasUnsent() || needsAll || submitBy !== null) {
            void run(isLast);
        }
    };

    const keep = (position: number, answer: Answer | null): void => {
        entries.set(position, { seq: seq + 1, answer });
        unsent.add(position);
        journal.write(Object.fromEntries(entries));
    };

    const waits = (): Partial<ExamState> => (state.status === 'saved' ? { status: 'waiting' } : {});

    const takeBack = async (): Promise<void> => {
        const lost = Object.entries(await journal.read())
            .map(([position, entry]) => [Number(position), entry] as const)
            .filter(([position, entry]) => entry.seq > (attempt.answers[position]?.seq ?? 0) && !unsent.has(position));

        if (lost.length === 0 || isOver()) {
            return;
        }

        for (const [position, { answer }] of lost) {
            keep(position, answer);
        }

        change({ ...waits(), answers: { ...state.answers, ...Object.fromEntries(lost.map(([position, { answer }]) => [position, answer])) } });
        plan(0);
    };

    return {
        getState: () => state,
        subscribe: (listener) => {
            listeners.add(listener);

            return () => listeners.delete(listener);
        },
        start: () => {
            isStopped = false;
            void takeBack();
            planNext();

            return () => {
                isStopped = true;
                clearTimeout(timer);
                dueAt = Infinity;
                flush(true);
            };
        },
        answer: (position, given, isTyping) => {
            const answer = wellFormed(given);
            keep(position, answer);
            change({ ...waits(), answers: { ...state.answers, [position]: answer } });

            // While the server can't be reached, the next attempt is planned already.
            if (failures === 0) {
                plan(isTyping ? delays.typing : delays.choice);
            }
        },
        flag: (position, isFlagged) => {
            const flags = new Set(state.flags);

            if (isFlagged) {
                flags.add(position);
            } else {
                flags.delete(position);
            }

            unsentFlags.set(position, seq + 1);
            change({ ...waits(), flags });

            if (failures === 0) {
                plan(delays.choice);
            }
        },
        goTo: (page) => {
            if (attempt.isSequential) {
                change({ isMoving: true });
                void run(false);
            } else {
                change({ page });
                flush();
            }
        },
        flush,
        submit: (by) => {
            if (submitBy === null && !isOver()) {
                submitBy = by;
                change({ status: 'submitting' });
                void run(false);
            }
        },
    };
}
