/*
 * Stands in for @inertiajs/react inside the gallery, where no server answers. Pages change
 * through the address hash, and what the shell saves is kept in memory.
 */
import { useRef, useState, useSyncExternalStore, type ComponentProps, type MouseEvent, type ReactNode } from 'react';

import type { SharedProps } from '@/shell';

interface GalleryPage {
    readonly props: SharedProps & { readonly errors?: Readonly<Record<string, string>> };
    readonly url: string;
    readonly flash?: { readonly toast?: string; readonly temporaryPassword?: string };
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

export const router = {
    on: () => () => undefined,
    visit,
    post: (_url: string, _data?: unknown, _options?: unknown): void => undefined,
    delete: (_url: string, _options?: unknown): void => undefined,
    put: (_url: string, choice: Save) => {
        onSave(choice);
    },
};

/** Keeps what is typed. Sending goes to the router above, which does nothing here and is watched in tests. */
export function useForm(initial: Record<string, unknown>): object {
    const [data, change] = useState(initial);
    const send = useRef((form: Record<string, unknown>): object => form);

    return {
        data,
        errors: readPage().props.errors ?? {},
        processing: false,
        setData: (key: string, value: unknown) => {
            change((current) => ({ ...current, [key]: value }));
        },
        transform: (callback: (form: Record<string, unknown>) => object) => {
            send.current = callback;
        },
        reset: () => {
            change(initial);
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
