import { useEffect, useRef, useState } from 'react';

import { has, send } from './request';
import type { GradebookRow } from './types';
import { partUrl } from './urls';
import { useGradesT } from './words';

export interface TypedMark {
    readonly userId: number;
    /** What the teacher typed. Empty takes the mark away. */
    readonly points: string;
}

/** A typed mark that the server doesn't have yet. */
export type Draft = TypedMark & {
    readonly columnId: number;
    /** `lost` when the connection failed, so that it can be sent again as it is. */
    readonly state: 'saving' | 'refused' | 'lost';
    readonly message?: string | undefined;
};

export interface Marks {
    readonly rows: readonly GradebookRow[];
    readonly draft: (columnId: number, userId: number) => Draft | undefined;
    readonly save: (columnId: number, typed: readonly TypedMark[]) => void;
    readonly retry: () => void;
    /** Takes over rows that another request brought. */
    readonly take: (rows: readonly GradebookRow[]) => void;
    readonly isSaving: boolean;
    /** How many marks are not saved because the connection failed. */
    readonly lost: number;
}

interface SavedMarks {
    readonly rows: readonly GradebookRow[];
    readonly errors: Readonly<Record<string, string>>;
    readonly conflicts: readonly number[];
}

type Drafts = Readonly<Record<string, Draft>>;

function isSavedMarks(body: unknown): body is SavedMarks {
    return has(body, 'rows', 'errors', 'conflicts') && Array.isArray(body.rows) && Array.isArray(body.conflicts);
}

/** Two answers can overtake each other. The version of each mark says which one is newer. */
function newest(late: GradebookRow, early: GradebookRow | undefined): GradebookRow {
    if (early === undefined) {
        return late;
    }

    const kept = Object.entries(early.cells).filter(([id, cell]) => cell !== undefined && cell.version > (late.cells[id]?.version ?? 0));

    return kept.length === 0 ? late : { ...early, cells: { ...late.cells, ...Object.fromEntries(kept) } };
}

function update(rows: readonly GradebookRow[], answers: readonly GradebookRow[]): readonly GradebookRow[] {
    return rows.map((row) => {
        const answer = answers.find(({ id }) => id === row.id);

        return answer === undefined ? row : newest(answer, row);
    });
}

const key = (columnId: number, userId: number): string => `${columnId}:${userId}`;

/** Keeps the marks on the page and saves what is typed, one request after the other. */
export function useMarks(courseId: number, given: readonly GradebookRow[]): Marks {
    const t = useGradesT();
    const [seen, setSeen] = useState(given);
    const [rows, setRows] = useState(given);
    const [drafts, setDrafts] = useState<Drafts>({});
    // Requests read the versions here: the page may not have shown the last answer yet.
    const latest = useRef(given);
    const queue = useRef(Promise.resolve());

    if (seen !== given) {
        setSeen(given);
        setRows(given.map((row) => newest(row, rows.find(({ id }) => id === row.id))));
    }

    useEffect(() => {
        latest.current = rows;
    }, [rows]);

    const take = (answers: readonly GradebookRow[]): void => {
        latest.current = update(latest.current, answers);
        setRows((current) => update(current, answers));
    };

    /** Says what became of the sent marks. One that was typed again in the meantime waits for its own answer. */
    const settle = (sent: readonly Draft[], result: (draft: Draft) => Draft | null): void => {
        setDrafts((current) => {
            const open = Object.entries(current).flatMap(([place, draft]) => {
                const next = sent.includes(draft) ? result(draft) : draft;

                return next === null ? [] : [[place, next] as const];
            });

            return Object.fromEntries(open);
        });
    };

    const submit = async (columnId: number, sent: readonly Draft[]): Promise<void> => {
        const marks = sent.map(({ userId, points }) => ({
            userId,
            points,
            version: latest.current.find(({ id }) => id === userId)?.cells[columnId]?.version ?? 0,
        }));
        const answer = await send('put', partUrl(courseId, { type: 'item', id: columnId }, '/marks'), { marks }, isSavedMarks);

        if (!answer.ok) {
            const [message] = Object.values(answer.errors);
            settle(sent, (draft) => ({ ...draft, state: message === undefined ? 'lost' : 'refused', message: message ?? t('grades.marks.not_saved') }));

            return;
        }

        const { errors, conflicts } = answer.body;
        take(answer.body.rows);
        settle(sent, (draft) => {
            if (conflicts.includes(draft.userId)) {
                const now = answer.body.rows.find(({ id }) => id === draft.userId)?.cells[columnId]?.points ?? '';

                return { ...draft, points: now, state: 'refused', message: t('grades.marks.changed', { typed: draft.points === '' ? '–' : draft.points }) };
            }

            const message = errors[draft.userId];

            return message === undefined ? null : { ...draft, state: 'refused', message };
        });
    };

    const save = (columnId: number, typed: readonly TypedMark[]): void => {
        const sent = typed.map((mark): Draft => ({ ...mark, columnId, state: 'saving' }));
        setDrafts((current) => ({ ...current, ...Object.fromEntries(sent.map((draft) => [key(columnId, draft.userId), draft])) }));
        queue.current = queue.current.then(() => submit(columnId, sent));
    };

    const all = Object.values(drafts);
    const lost = all.filter(({ state }) => state === 'lost');

    return {
        rows,
        draft: (columnId, userId) => drafts[key(columnId, userId)],
        save,
        retry: () => {
            for (const columnId of new Set(lost.map((draft) => draft.columnId))) {
                save(
                    columnId,
                    lost.filter((draft) => draft.columnId === columnId),
                );
            }
        },
        take,
        isSaving: all.some(({ state }) => state === 'saving'),
        lost: lost.length,
    };
}
