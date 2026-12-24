import { fireEvent, screen, waitFor } from '@testing-library/react';
import { afterEach, describe, expect, it, vi, type Mock } from 'vitest';

import { router } from '../../../../resources/gallery/inertia';
import { NotificationSettings } from '../../../../resources/gallery/pages/Notifications';
import { renderPage } from '../../../../tests/js/render';
import { toBytes } from '../../resources/js/lib/push';

interface Browser {
    readonly permission?: NotificationPermission;
    /** What the person answers. */
    readonly answer?: NotificationPermission;
    /** The address this browser has already. */
    readonly endpoint?: string;
    readonly keys?: Readonly<Record<string, string>>;
}

/** Gives jsdom the push features of a real browser. */
function pretend({ permission = 'default', answer = 'granted', endpoint, keys = { p256dh: 'P', auth: 'A' } }: Browser): { readonly unsubscribe: Mock; readonly subscribe: Mock } {
    const unsubscribe = vi.fn<() => Promise<boolean>>(async () => Promise.resolve(true));
    const subscribe = vi.fn<() => Promise<object>>(async () => Promise.resolve({ toJSON: () => ({ endpoint: 'https://push.example/new', keys }) }));
    const registration = { pushManager: { getSubscription: async () => Promise.resolve(endpoint === undefined ? null : { endpoint, unsubscribe }), subscribe } };
    const notification = { permission, requestPermission: async () => Promise.resolve((notification.permission = answer)) };

    vi.stubGlobal('PushManager', {});
    vi.stubGlobal('Notification', notification);
    Object.defineProperty(navigator, 'serviceWorker', {
        configurable: true,
        value: { getRegistration: async () => Promise.resolve(registration), register: async () => Promise.resolve(registration), ready: Promise.resolve(registration) },
    });

    return { unsubscribe, subscribe };
}

const turnOn = async (): Promise<void> => {
    fireEvent.click(await screen.findByRole('button', { name: 'Turn on notifications here' }));
};

afterEach(() => {
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
    Reflect.deleteProperty(navigator, 'serviceWorker');
});

describe('push on this device', () => {
    it('is turned on with one click', async () => {
        const { subscribe } = pretend({});
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<NotificationSettings />);

        await turnOn();

        await waitFor(() => {
            expect(post).toHaveBeenCalledWith('/notifications/devices', { endpoint: 'https://push.example/new', p256dh: 'P', auth: 'A' }, expect.anything());
        });
        expect(subscribe).toHaveBeenCalledWith({ userVisibleOnly: true, applicationServerKey: toBytes('BAAA') });
    });

    it('replaces an address that belongs to somebody else or to an old key', async () => {
        const { unsubscribe, subscribe } = pretend({ permission: 'granted', endpoint: 'https://push.example/other' });
        await renderPage(<NotificationSettings />);

        await turnOn();

        await waitFor(() => {
            expect(subscribe).toHaveBeenCalled();
        });
        expect(unsubscribe).toHaveBeenCalled();
    });

    it('says how to undo a no', async () => {
        pretend({ answer: 'denied' });
        await renderPage(<NotificationSettings />);

        await turnOn();

        expect(await screen.findByText(/This browser blocks notifications/)).toBeDefined();
    });

    it('stays off when the person closes the question', async () => {
        pretend({ answer: 'default' });
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<NotificationSettings />);

        await turnOn();

        await waitFor(() => {
            expect(screen.getByRole<HTMLButtonElement>('button', { name: 'Turn on notifications here' }).disabled).toBe(false);
        });
        expect(post).not.toHaveBeenCalled();
    });

    it('says when it did not work', async () => {
        pretend({ keys: {} });
        await renderPage(<NotificationSettings />);

        await turnOn();

        expect(await screen.findByText('This device could not be connected. Check your connection and try again.')).toBeDefined();
    });

    it('is turned off here and on the server', async () => {
        const { unsubscribe } = pretend({ permission: 'granted', endpoint: 'https://push.example/1' });
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<NotificationSettings />);
        expect(await screen.findByText('Notifications are on for this device.')).toBeDefined();

        fireEvent.click(screen.getByRole('button', { name: 'Turn off Unknown device' }));
        await waitFor(() => {
            expect(remove).toHaveBeenCalledWith('/notifications/devices/2', expect.anything());
        });
        expect(unsubscribe).not.toHaveBeenCalled();

        fireEvent.click(screen.getByRole('button', { name: 'Turn off Chrome · Android' }));
        await waitFor(() => {
            expect(remove).toHaveBeenCalledWith('/notifications/devices/1', expect.anything());
        });
        expect(unsubscribe).toHaveBeenCalled();
    });

    it('sends a test', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<NotificationSettings />);

        fireEvent.click(screen.getByRole('button', { name: 'Send a test to Chrome · Android' }));

        expect(post).toHaveBeenCalledWith('/notifications/devices/1/test', {}, expect.anything());
    });

    it.each([
        ['Mozilla/5.0 (Windows NT 10.0)', "This browser can't show notifications."],
        ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)', /first add Kani to your home screen/],
    ])('explains a browser without push: %s', async (agent, text) => {
        vi.spyOn(navigator, 'userAgent', 'get').mockReturnValue(agent);
        await renderPage(<NotificationSettings />);

        expect(await screen.findByText(text)).toBeDefined();
    });
});
