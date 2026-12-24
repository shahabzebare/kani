import { act, screen } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { loadWhenOnline } from '@/lib/loadWhenOnline';
import { registerWorker } from '@/lib/worker';
import ErrorPage from '@/pages/Error';
import { AppShell } from '@/shell/AppShell';
import { ErrorShell } from '@/shell/ErrorShell';

import { sharedProps } from '../../resources/gallery/samples';
import { renderPage } from './render';

type Listener = (event: object) => void;

/** Not part of the build, so TypeScript doesn't know it. */
const workerFile = '../../public/sw.js';
const day = 24 * 60 * 60 * 1000;
const answer = (text: string, age = 0): Response => new Response(text, { headers: { Date: new Date(Date.now() - age).toUTCString() } });

/** Runs public/sw.js as a browser would, with a store and a network that the test controls. */
async function startWorker(): Promise<{
    readonly network: ReturnType<typeof vi.fn<(address: unknown, options?: object) => Promise<Response>>>;
    readonly store: Map<string, Response>;
    readonly tell: (type: string, event?: object) => Promise<Response | undefined>;
}> {
    const listeners = new Map<string, Listener>();
    const store = new Map<string, Response>();
    const network = vi.fn<(address: unknown, options?: object) => Promise<Response>>(async () => Promise.resolve(answer('offline page')));
    const cache = {
        put: async (key: string, value: Response) => Promise.resolve(void store.set(key, value)),
        match: async (key: string) => Promise.resolve(store.get(key)?.clone()),
    };

    vi.stubGlobal('self', {
        addEventListener: (type: string, listener: Listener) => listeners.set(type, listener),
        skipWaiting: () => undefined,
        clients: { claim: async () => Promise.resolve() },
        registration: { navigationPreload: { enable: async () => Promise.resolve() } },
    });
    vi.stubGlobal('caches', { open: async () => Promise.resolve(cache) });
    vi.stubGlobal('fetch', network);
    vi.resetModules();
    await import(/* @vite-ignore */ workerFile);

    return {
        network,
        store,
        tell: async (type, event = {}) => {
            const waits: unknown[] = [];
            let response: Promise<Response> | undefined;
            listeners.get(type)?.({
                ...event,
                waitUntil: (work: unknown) => waits.push(work),
                respondWith: (work: Promise<Response>) => {
                    response = work;
                },
            });
            const result = await response;
            await Promise.all(waits);

            return result;
        },
    };
}

const open = (path: string, request: object = {}): object => ({ request: { url: `https://kani.test${path}`, mode: 'navigate', method: 'GET', ...request } });
const down = async (): Promise<Response> => Promise.reject(new TypeError('Failed to fetch'));

afterEach(() => {
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
});

describe('the service worker', () => {
    it('keeps one page, fetched without the cookies of the person', async () => {
        const { network, store, tell } = await startWorker();

        await tell('install');
        await tell('activate');

        expect(network).toHaveBeenCalledExactlyOnceWith('/offline', { credentials: 'omit', cache: 'no-store' });
        expect([...store.keys()]).toEqual(['/offline']);
    });

    it('installs without the page, because push messages work alone', async () => {
        const { network, store, tell } = await startWorker();
        network.mockImplementation(down);

        await tell('install');

        expect(store.size).toBe(0);
        expect((await tell('fetch', open('/')))?.type).toBe('error');
    });

    it('always asks the network for a page and never keeps the answer', async () => {
        const { network, store, tell } = await startWorker();
        await tell('install');
        network.mockImplementation(async () => Promise.resolve(answer('grades of Avin')));

        expect(await (await tell('fetch', open('/grades')))?.text()).toBe('grades of Avin');
        network.mockImplementation(down);
        expect(await (await tell('fetch', open('/grades')))?.text()).toBe('offline page');
        expect([...store.keys()]).toEqual(['/offline']);
        expect(await store.get('/offline')?.clone().text()).toBe('offline page');
    });

    it('uses the answer that the browser asked for early', async () => {
        const { network, tell } = await startWorker();
        await tell('install');

        expect(await (await tell('fetch', { ...open('/'), preloadResponse: Promise.resolve(answer('early')) }))?.text()).toBe('early');
        expect(network).toHaveBeenCalledOnce();
    });

    it.each([
        ['saving an exam answer', '/exam/7/answers', { mode: 'cors', method: 'POST' }],
        ['reading an exam', '/exam/7', { mode: 'cors' }],
        ['an Inertia visit', '/courses', { mode: 'cors' }],
        ['a form', '/login', { method: 'POST' }],
        ['a file', '/files/9c1d', {}],
    ])('stays out of %s', async (_name, path, request) => {
        const { network, tell } = await startWorker();

        expect(await tell('fetch', open(path, request))).toBeUndefined();
        expect(network).not.toHaveBeenCalled();
    });

    it('gets the page again when the kept one is older than a day', async () => {
        const { network, store, tell } = await startWorker();
        store.set('/offline', answer('old words', 2 * day));
        network.mockImplementation(async (address) => Promise.resolve(answer(address === '/offline' ? 'new words' : 'home')));

        await tell('fetch', open('/'));

        expect(await store.get('/offline')?.text()).toBe('new words');
    });
});

describe('registering it', () => {
    afterEach(() => {
        Reflect.deleteProperty(navigator, 'serviceWorker');
    });

    it('waits for the page and survives a browser that refuses', async () => {
        const register = vi.fn<() => Promise<never>>(async () => Promise.reject(new Error('refused')));
        registerWorker();
        Object.defineProperty(navigator, 'serviceWorker', { configurable: true, value: { register } });
        registerWorker();
        expect(register).not.toHaveBeenCalled();

        dispatchEvent(new Event('load'));
        await Promise.resolve();

        expect(register).toHaveBeenCalledExactlyOnceWith('/sw.js', { scope: '/' });
    });
});

describe('parts that load late', () => {
    it('wait for the connection', async () => {
        const online = vi.spyOn(navigator, 'onLine', 'get').mockReturnValue(false);
        const load = vi.fn<() => Promise<string>>().mockRejectedValueOnce(new TypeError('offline')).mockResolvedValue('part');
        const loading = loadWhenOnline(load);
        await Promise.resolve();
        await Promise.resolve();
        expect(load).toHaveBeenCalledOnce();

        online.mockReturnValue(true);
        dispatchEvent(new Event('online'));

        await expect(loading).resolves.toBe('part');
    });

    it('fail when something else is wrong', async () => {
        await expect(loadWhenOnline(async () => Promise.reject(new Error('broken')))).rejects.toThrow('broken');
    });
});

describe('error pages', () => {
    beforeEach(() => {
        localStorage.clear();
    });

    it.each([
        [403, "You can't open this page"],
        [404, "We can't find this page"],
    ] as const)('say what %i means and lead home', async (status, title) => {
        await renderPage(
            <ErrorShell>
                <ErrorPage status={status} />
            </ErrorShell>,
        );

        expect(screen.getByRole('heading', { level: 1, name: title })).toBeDefined();
        expect(screen.getByRole('link', { name: 'Go to the home page' }).getAttribute('href')).toBe('#dashboard');
        expect(screen.getAllByRole('navigation').length).toBeGreaterThan(0);
    });

    it('show a guest no navigation', async () => {
        await renderPage(
            <ErrorShell>
                <ErrorPage status={404} />
            </ErrorShell>,
            { props: { user: null, navigation: { primary: [], sections: [] } } },
        );

        expect(screen.queryByRole('navigation')).toBeNull();
    });

    it('leave the language for the page without a connection', async () => {
        await renderPage(<ErrorPage status={404} />, { locale: 'ar' });

        expect(localStorage.getItem('kani.lang')).toBe('ar');
        expect(localStorage.getItem('kani.theme')).toBe('light');
    });
});

describe('the current place', () => {
    it('is the courses for work inside a course', async () => {
        const props = { ...sharedProps('en', { style: 'classic', theme: 'light' }), course: {} };
        await renderPage(<AppShell>Quiz</AppShell>, { url: '/content/pages/7', props });
        await act(async () => Promise.resolve());

        expect(document.querySelector('.k-sidebar [aria-current="page"]')?.getAttribute('href')).toBe('#courses');
    });
});
