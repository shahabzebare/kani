/*
 * Stands in for @inertiajs/react inside the gallery, where no server answers. Pages change
 * through the address hash, and what the shell saves is kept in memory.
 */
import { useRef, useState, useSyncExternalStore, type ComponentProps, type MouseEvent, type ReactNode } from 'react';

import type { SharedProps } from '@/shell';

interface GalleryPage {
    readonly props: SharedProps & { readonly errors?: Readonly<Record<string, string>> };
    readonly url: string;
    readonly flash?: { readonly toast?: string; readonly temporaryPassword?: string; readonly whatsApp?: { readonly text: string; readonly url: string } };
}

type Save = Partial<{ locale: SharedProps['locale']; style: SharedProps['appearance']['style']; theme: SharedProps['appearance']['theme'] }>;

let page: GalleryPage | null = null;
let onSave: (choice: Save) => void = () => undefined;
const listeners = new Set<() => void>();

export function setPage(next: GalleryPage): void {
    page = { ...next, props: { errors: {}, ...next.props }, flash: next.flash ?? {} };
    for (const notify of listeners) {
        notify();
    }
}

export function onSaved(handler: (choice: Save) => void): void {
    onSave = handler;
}

function readPage(): GalleryPage {
    if (page === null) {
        throw new Error('Call setPage before rendering the gallery.');
    }

    return page;
}

function subscribe(notify: () => void): () => void {
    listeners.add(notify);

    return () => listeners.delete(notify);
}

export function usePage(): GalleryPage {
    return useSyncExternalStore(subscribe, readPage);
}

function visit(href: string): void {
    location.hash = href.replace(/^\//, '').split('?')[0] ?? '';
    scrollTo({ top: 0 });
}

interface GalleryRouter {
    readonly on: () => () => undefined;
    readonly visit: (href: string, options?: unknown) => void;
    readonly post: (url: string, data?: unknown, options?: unknown) => void;
    readonly delete: (url: string, options?: unknown) => void;
    readonly put: (url: string, data: Save, options?: unknown) => void;
    readonly reload: (options?: unknown) => void;
    /** No answer ever comes here, so the page stays as it was. */
    readonly optimistic: (change: unknown) => GalleryRouter;
}

export const router: GalleryRouter = {
    on: () => () => undefined,
    visit,
    post: (_url: string, _data?: unknown, _options?: unknown): void => undefined,
    delete: (_url: string, _options?: unknown): void => undefined,
    put: (_url: string, choice: Save) => {
        onSave(choice);
    },
    reload: (_options?: unknown): void => undefined,
    optimistic: () => router,
};

export interface GalleryRequest {
    readonly method: string;
    readonly url: string;
    readonly data?: unknown;
}

type Answer = (request: GalleryRequest) => unknown;

let answer: Answer = () => ({});

/** Says what the server would answer to requests that stay on the page. Throw to refuse one. */
export function onRequest(handler: Answer): void {
    answer = handler;
}

export const http = {
    getClient: () => ({
        request: async (request: GalleryRequest): Promise<{ readonly data: string }> => {
            // As in a real app, the answer never comes at once.
            await Promise.resolve();

            return { data: JSON.stringify(answer(request)) };
        },
    }),
};

/** Asks nobody here. */
export function usePoll(_interval: number): void {
    // Nothing changes in the gallery.
}

type FormData = Record<string, unknown>;

/** Keeps what is typed. Sending goes to the router above, which does nothing here and is watched in tests. */
export function useForm(initial: FormData | (() => FormData)): object {
    const [start] = useState(initial);
    const [data, change] = useState(start);
    const send = useRef((form: FormData): object => form);

    return {
        data,
        errors: readPage().props.errors ?? {},
        processing: false,
        setData: (key: string | ((current: FormData) => FormData), value?: unknown) => {
            change(typeof key === 'string' ? (current) => ({ ...current, [key]: value }) : key);
        },
        transform: (callback: (form: FormData) => object) => {
            send.current = callback;
        },
        reset: () => {
            change(start);
        },
        post: (url: string, options?: unknown) => {
            router.post(url, send.current(data), options);
        },
        put: (url: string, options?: unknown) => {
            router.post(url, send.current(data), options);
        },
    };
}

export function Head(): null {
    return null;
}

type LinkProps = ComponentProps<'a'> & {
    readonly href: string;
    readonly prefetch?: unknown;
    readonly cacheFor?: unknown;
    readonly preserveScroll?: boolean;
};

export function Link({ href, prefetch: _prefetch, cacheFor: _cacheFor, preserveScroll: _scroll, onClick, children, ...props }: LinkProps): ReactNode {
    return (
        <a
            {...props}
            href={`#${href.replace(/^\//, '')}`}
            onClick={(event: MouseEvent<HTMLAnchorElement>) => {
                event.preventDefault();
                onClick?.(event);
                visit(href);
            }}
        >
            {children}
        </a>
    );
}
