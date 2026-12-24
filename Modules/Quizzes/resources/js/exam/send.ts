import type { AttemptPage, Reply, SaveReply, Send } from './types';

const timeout = 15_000;
/** Browsers let requests outlive a page only up to 64 KB. */
const keepaliveLimit = 60_000;

function isReply(value: unknown): value is SaveReply {
    return typeof value === 'object' && value !== null && 'status' in value && typeof value.status === 'string';
}

function isReceipt(value: unknown): boolean {
    return typeof value === 'object' && value !== null && 'code' in value;
}

/** The connection of one attempt page. Never rejects: whatever goes wrong is null. */
export function createSend({ id, token }: Pick<AttemptPage, 'id' | 'token'>): Send {
    return async (action, request, isLast): Promise<Reply> => {
        const body = JSON.stringify(request);

        try {
            const response = await fetch(`/exam/attempts/${id}/${action}`, {
                method: 'POST',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Attempt-Token': token },
                body,
                cache: 'no-store',
                keepalive: isLast && body.length < keepaliveLimit,
                signal: AbortSignal.timeout(timeout),
            });
            const reply: unknown = await response.json();

            if (response.ok && isReceipt(reply)) {
                return { status: 'submitted' };
            }

            return isReply(reply) ? reply : null;
        } catch {
            return null;
        }
    };
}
