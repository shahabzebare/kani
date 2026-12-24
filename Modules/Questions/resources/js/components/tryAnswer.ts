import { token } from '@/lib/upload';
import type { Answer, AnswerResult } from '@/ui';

/** MarkedAnswerData on the server. */
export interface MarkedAnswer {
    readonly result: AnswerResult;
    /** Null while a person has to read the answer. */
    readonly fraction: number | null;
    readonly feedback: readonly string[];
}

function isMarked(value: unknown): value is MarkedAnswer {
    return typeof value === 'object' && value !== null && 'result' in value && 'feedback' in value;
}

/** Null when the server couldn't be reached. */
export async function tryAnswer(question: number, version: number, answer: Answer | null): Promise<MarkedAnswer | null> {
    try {
        const response = await fetch(`/questions/${question}/versions/${version}/try`, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': token() },
            body: JSON.stringify({ answer }),
        });
        const marked: unknown = await response.json();

        return response.ok && isMarked(marked) ? marked : null;
    } catch {
        return null;
    }
}
