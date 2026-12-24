import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import type { Answer } from '@/ui';

import type { Journal, JournalEntries } from '../../resources/js/exam/journal';
import { createSession, type ExamSession } from '../../resources/js/exam/session';
import type { AttemptPage, Reply, SaveReply, SaveRequest } from '../../resources/js/exam/types';

const attempt: AttemptPage = {
    id: 7,
    token: 'secret',
    seq: 100,
    now: 0,
    deadline: 60_000,
    page: 1,
    isSequential: false,
    isPreview: false,
    questions: [],
    places: [1, 2, 3].map((position) => ({ position, page: position })),
    answers: { 1: { seq: 90, value: { choice: 'a' } } },
    flags: [],
};

const text = (value: string): Answer => ({ text: value });

/** The server's side of the rules: it takes a save only when it knows everything before it. */
function server(first = attempt.seq): {
    readonly requests: { action: string; request: SaveRequest; isLast: boolean }[];
    readonly answers: Record<number, Answer | null>;
    next: (Reply | 'lost')[];
    readonly send: (action: 'save' | 'submit', request: SaveRequest, isLast: boolean) => Promise<Reply>;
    restart: () => void;
} {
    let seq = first;
    const answers: Record<number, Answer | null> = {};
    const say = (status: SaveReply['status']): SaveReply => ({ status, seq, now: 5, deadline: 60_000, page: 1, refused: [], questions: [] });

    return {
        requests: [],
        answers,
        next: [],
        async send(action, request, isLast) {
            this.requests.push({ action, request, isLast });
            await Promise.resolve();
            const forced = this.next.shift();

            if (forced !== undefined && forced !== 'lost') {
                return forced;
            }

            if (action === 'submit') {
                Object.assign(answers, request.answers);

                return forced === 'lost' ? null : { status: 'submitted' };
            }

            if (request.seq <= seq) {
                return say('duplicate');
            }

            if (request.base > seq && !request.full) {
                return say('resync');
            }

            Object.assign(answers, request.answers);
            seq = request.seq;

            return forced === 'lost' ? null : say('ok');
        },
        restart() {
            seq = first;
            for (const position of Object.keys(answers)) {
                Reflect.deleteProperty(answers, position);
            }
        },
    };
}

function memory(stored: JournalEntries = {}): Journal & { entries: () => JournalEntries } {
    let entries = stored;

    return {
        entries: () => entries,
        read: async () => Promise.resolve(entries),
        write: (next) => {
            entries = next;
        },
        clear: () => {
            entries = {};
        },
    };
}

function begin(options: { readonly journal?: Journal; readonly attempt?: Partial<AttemptPage> } = {}): { session: ExamSession; backend: ReturnType<typeof server> } {
    const backend = server();
    const session = createSession({
        attempt: { ...attempt, ...options.attempt },
        send: async (action, request, isLast) => backend.send(action, request, isLast),
        journal: options.journal ?? memory(),
        random: () => 0.5,
    });
    session.start();

    return { session, backend };
}

const wait = async (ms: number): Promise<void> => {
    await vi.advanceTimersByTimeAsync(ms);
};

beforeEach(() => {
    vi.useFakeTimers();
});
afterEach(() => {
    vi.useRealTimers();
});

describe('saving', () => {
    it('sends a choice after two seconds and typed text after ten', async () => {
        const { session, backend } = begin();

        session.answer(2, text('Kur'), true);
        expect(session.getState().status).toBe('waiting');
        await wait(9000);
        expect(backend.requests).toHaveLength(0);
        session.answer(3, { choice: 'b' }, false);
        await wait(2000);

        expect(backend.requests).toHaveLength(1);
        expect(backend.requests[0]).toMatchObject({ action: 'save', request: { seq: 101, base: 100, full: false, answers: { 2: { text: 'Kur' }, 3: { choice: 'b' } } } });
        expect(session.getState().status).toBe('saved');
    });

    it('sends again what changed while a save was on its way', async () => {
        const { session, backend } = begin();
        session.answer(2, text('one'), false);
        session.flush();
        session.answer(2, text('two'), false);
        await wait(0);
        expect(session.getState().status).toBe('waiting');
        await wait(2000);

        expect(backend.answers[2]).toEqual(text('two'));
        expect(session.getState().status).toBe('saved');
    });

    it('keeps a flag that changed while a save was on its way', async () => {
        const { session, backend } = begin();
        session.flag(2, true);
        session.flush();
        session.flag(2, false);
        await wait(2000);

        expect(backend.requests.map(({ request }) => request.flags)).toEqual([{ 2: true }, { 2: false }]);
    });

    it('asks the server now and then without news', async () => {
        const { backend } = begin();
        await wait(60_000);

        expect(backend.requests[0]?.request.answers).toEqual({});
    });

    it('drops half characters, which would spoil the whole save', async () => {
        const { session, backend } = begin();
        session.answer(2, text('a\uD83D'), false);
        await wait(2000);

        expect(backend.answers[2]).toEqual(text('a'));
    });

    it('says which answers the server could not use, until they are given again', async () => {
        const { session, backend } = begin();
        backend.next = [{ status: 'ok', seq: 101, now: 5, deadline: 0, page: 1, refused: [2], questions: [] }];
        session.answer(2, { choice: 'gone' }, false);
        await wait(2000);
        expect(session.getState().refused).toEqual([2]);

        session.answer(2, { choice: 'a' }, false);
        await wait(2100);
        expect(session.getState().refused).toEqual([]);
    });
});

describe('when something breaks', () => {
    it('repeats until the connection is back, and loses nothing typed meanwhile', async () => {
        const { session, backend } = begin();
        backend.next = [null, null, null];
        session.answer(2, text('one'), false);
        await wait(2000);
        expect(session.getState()).toMatchObject({ status: 'offline', isRetrying: true });

        session.answer(3, text('two'), false);
        await wait(30_000);

        expect(backend.answers).toEqual({ 2: text('one'), 3: text('two') });
        expect(session.getState()).toMatchObject({ status: 'saved', isRetrying: false });
    });

    it('uses a new number when only the reply was lost', async () => {
        const { session, backend } = begin();
        backend.next = ['lost'];
        session.answer(2, text('one'), false);
        await wait(10_000);

        expect(backend.requests.map(({ request }) => request.seq)).toEqual([101, 102]);
        expect(session.getState().status).toBe('saved');
    });

    it('sends everything again to a server that forgot', async () => {
        const { session, backend } = begin();
        session.answer(2, text('one'), false);
        await wait(2000);
        backend.restart();
        session.answer(3, text('two'), false);
        await wait(2100);

        expect(backend.requests.at(-1)?.request).toMatchObject({ full: true, answers: { 1: { choice: 'a' }, 2: text('one'), 3: text('two') } });
        expect(backend.answers).toEqual({ 1: { choice: 'a' }, 2: text('one'), 3: text('two') });
    });

    it('skips over numbers that another request has used', async () => {
        const { session, backend } = begin();
        backend.next = [{ status: 'duplicate', seq: 140, now: 5, deadline: 0, page: 1, refused: [], questions: [] }];
        session.answer(2, text('one'), false);
        await wait(2100);

        expect(backend.requests.at(-1)?.request.seq).toBe(141);
        expect(backend.answers[2]).toEqual(text('one'));
    });

    it('waits when the server asks for it, and outside the exam network', async () => {
        const { session, backend } = begin();
        const reply = { seq: 100, now: 5, deadline: 0, page: 1, refused: [], questions: [] };
        backend.next = [{ ...reply, status: 'slow' }, { ...reply, status: 'network' }];
        session.answer(2, text('one'), false);
        await wait(4000);
        expect(session.getState().status).toBe('outside');
        await wait(10_000);

        expect(session.getState().status).toBe('saved');
    });

    it('stops when another page took over', async () => {
        const { session, backend } = begin();
        backend.next = [{ status: 'stale', seq: 100, now: 5, deadline: 0, page: 1, refused: [], questions: [] }];
        session.answer(2, text('one'), false);
        await wait(120_000);

        expect(session.getState().status).toBe('stale');
        expect(backend.requests).toHaveLength(1);
    });
});

describe('a browser that was closed', () => {
    it('takes back what the server never got, and nothing older', async () => {
        const journal = memory({ 1: { seq: 80, answer: { choice: 'old' } }, 2: { seq: 95, answer: text('typed on the bus') } });
        const { session, backend } = begin({ journal });
        await wait(0);

        expect(session.getState().answers).toEqual({ 1: { choice: 'a' }, 2: text('typed on the bus') });
        expect(backend.answers).toEqual({ 2: text('typed on the bus') });
    });

    it('sends what waits when the page goes away', async () => {
        const backend = server();
        const session = createSession({ attempt, send: async (action, request, isLast) => backend.send(action, request, isLast), journal: memory() });
        const stop = session.start();
        session.answer(2, text('one'), true);
        stop();
        await wait(60_000);

        expect(backend.requests).toHaveLength(1);
        expect(backend.requests[0]?.isLast).toBe(true);
    });
});

describe('handing in', () => {
    it('sends every answer, repeats until it arrives, and then forgets them on this device', async () => {
        const journal = memory();
        const { session, backend } = begin({ journal });
        session.answer(2, text('one'), true);
        backend.next = [null];
        session.submit('student');
        await wait(0);
        expect(session.getState()).toMatchObject({ status: 'submitting', isRetrying: true });
        await wait(5000);

        expect(session.getState().status).toBe('submitted');
        expect(backend.requests.at(-1)).toMatchObject({ action: 'submit', request: { full: true, answers: { 1: { choice: 'a' }, 2: text('one') } } });
        expect(backend.requests.at(-1)?.request.isTimer).toBeUndefined();
        expect(journal.entries()).toEqual({});
    });

    it('waits for the save that is on its way', async () => {
        const { session, backend } = begin();
        session.answer(2, text('one'), false);
        session.flush();
        session.submit('timer');
        await wait(100);

        expect(backend.requests.map(({ action }) => action)).toEqual(['save', 'submit']);
        expect(backend.requests[1]?.request.isTimer).toBe(true);
    });

    it('hands in when the server says that the time is over', async () => {
        const { session, backend } = begin();
        backend.next = [{ status: 'late', seq: 100, now: 70_000, deadline: 60_000, page: 1, refused: [], questions: [] }];
        session.answer(2, text('one'), false);
        await wait(2100);

        expect(backend.requests.map(({ action }) => action)).toEqual(['save', 'submit']);
        expect(session.getState().status).toBe('submitted');
    });
});

describe('pages', () => {
    it('moves at once when students may go back', () => {
        const { session } = begin();
        session.goTo(3);

        expect(session.getState().page).toBe(3);
    });

    it('waits for the questions of a quiz in a fixed order', async () => {
        const { session, backend } = begin({ attempt: { isSequential: true } });
        const question = { position: 2, page: 2, maxMark: 1, question: { versionId: 1, kind: 'essay' as const, text: '', options: [], minWords: null, maxWords: null, lines: null, template: null } };
        backend.next = [null, { status: 'ok', seq: 102, now: 5, deadline: 0, page: 2, refused: [], questions: [question] }];
        session.goTo(2);
        await wait(0);
        expect(session.getState()).toMatchObject({ page: 1, isMoving: true });
        await wait(5000);

        expect(backend.requests.at(-1)?.request).toMatchObject({ page: 2, wantsQuestions: true });
        expect(session.getState()).toMatchObject({ page: 2, isMoving: false, questions: [question] });
    });
});
