import { http } from '@inertiajs/react';

export type Answer<Body> = { readonly ok: true; readonly body: Body } | { readonly ok: false; readonly errors: Readonly<Record<string, string>> };

type Method = 'get' | 'put';

function record(value: unknown): Readonly<Record<string, unknown>> {
    return typeof value === 'object' && value !== null ? { ...value } : {};
}

/** The errors of a refused form, the first text of each field. Empty when something else went wrong. */
function readErrors(failure: unknown): Readonly<Record<string, string>> {
    const { data } = record(record(failure)['response']);

    if (typeof data !== 'string') {
        return {};
    }

    try {
        const texts = Object.entries(record(record(JSON.parse(data))['errors'])).map(([field, messages]): [string, string] => [field, Array.isArray(messages) ? String(messages[0]) : '']);

        return Object.fromEntries<string>(texts);
    } catch {
        return {};
    }
}

/**
 * Asks the server without leaving the page. For marks, which are saved while the teacher types on.
 *
 * `isBody` says whether the answer is what it should be. A page of a proxy or a sign-in form is not.
 */
export async function send<Body>(method: Method, url: string, data: unknown, isBody: (body: unknown) => body is Body): Promise<Answer<Body>> {
    try {
        const response = await http.getClient().request({ method, url, data, headers: { Accept: 'application/json' } });
        const body: unknown = JSON.parse(response.data);

        return isBody(body) ? { ok: true, body } : { ok: false, errors: {} };
    } catch (error) {
        return { ok: false, errors: readErrors(error) };
    }
}

export function has<Key extends string>(value: unknown, ...keys: readonly Key[]): value is Readonly<Record<Key, unknown>> {
    return typeof value === 'object' && value !== null && keys.every((key) => key in value);
}
