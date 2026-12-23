/*
 * Answers the requests that pages send themselves, so that they work in the gallery. Everything else goes on as before.
 */
import { pickedQuestions } from './pages/Quizzes';

/** As in the sample of the exam page. */
const deadline = Date.now() + 18 * 60_000;

function isSave(value: unknown): value is { readonly seq: number; readonly page: number } {
    return typeof value === 'object' && value !== null && 'seq' in value && 'page' in value;
}

function reply(url: string, body: string): unknown {
    if (/^\/exam\/attempts\/\d+\/save$/.test(url)) {
        const request: unknown = JSON.parse(body);

        return isSave(request) ? { status: 'ok', seq: request.seq, now: Date.now(), deadline, page: request.page, refused: [], questions: [] } : null;
    }

    if (/^\/exam\/attempts\/\d+\/submit$/.test(url)) {
        return { code: 'Q-7-4F2A' };
    }

    if (url.endsWith('/try')) {
        return { result: 'correct', fraction: 1, feedback: [] };
    }

    return url.includes('/questions/pick') ? pickedQuestions('en') : null;
}

export function answerRequests(): void {
    const send = globalThis.fetch.bind(globalThis);

    globalThis.fetch = async (input, options) => {
        const found = typeof input === 'string' ? reply(input, typeof options?.body === 'string' ? options.body : '{}') : null;

        return found === null ? send(input, options) : Response.json(found);
    };
}
