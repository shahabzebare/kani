import type { Locale } from './locales';

export type Messages = Readonly<Record<string, string>>;
export type MessageLoader = () => Promise<Messages>;

/** Loaded messages per locale. Only the locale in use is ever downloaded. */
const store = new Map<Locale, Messages>();
const pending = new Map<string, Promise<void>>();

export function addMessages(locale: Locale, messages: Messages): void {
    store.set(locale, { ...store.get(locale), ...messages });
}

export function messagesFor(locale: Locale): Messages {
    return store.get(locale) ?? {};
}

/** Loads one message file once. A failed download is forgotten so that it can be retried. */
export function loadMessages(locale: Locale, scope: string, loader: MessageLoader): Promise<void> {
    const key = `${locale}:${scope}`;
    const existing = pending.get(key);

    if (existing !== undefined) {
        return existing;
    }

    const request = loader().then(
        (messages) => {
            addMessages(locale, messages);
        },
        (error: unknown) => {
            pending.delete(key);
            throw error;
        },
    );

    pending.set(key, request);

    return request;
}
