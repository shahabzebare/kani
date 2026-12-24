/** What this browser can do about push messages at the moment. */
export type PushState =
    /** It has no push at all. */
    | 'unsupported'
    /** An iPhone or iPad, where only a page on the home screen may send messages. */
    | 'needs_home_screen'
    /** The person said no. Only the browser's own settings can change that. */
    | 'blocked'
    | 'off'
    | 'on';

export interface PushAddress {
    readonly endpoint: string;
    readonly p256dh: string;
    readonly auth: string;
}

const workerUrl = '/sw.js';

function isAppleTouch(): boolean {
    // An iPad says that it is a Mac, but Macs have no touch screen.
    return /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.userAgent.includes('Macintosh') && navigator.maxTouchPoints > 1);
}

function isSupported(): boolean {
    return 'serviceWorker' in navigator && 'PushManager' in globalThis && 'Notification' in globalThis;
}

async function subscription(): Promise<PushSubscription | null> {
    const registration = await navigator.serviceWorker.getRegistration('/');

    return (await registration?.pushManager.getSubscription()) ?? null;
}

/** @param known the addresses that Kani has for this person */
export async function readPushState(known: readonly string[]): Promise<PushState> {
    if (!isSupported()) {
        return isAppleTouch() ? 'needs_home_screen' : 'unsupported';
    }

    if (Notification.permission === 'denied') {
        return 'blocked';
    }

    const current = await subscription();

    return current !== null && known.includes(current.endpoint) ? 'on' : 'off';
}

/** The browser wants the key as bytes. */
export function toBytes(key: string): Uint8Array<ArrayBuffer> {
    const base64 = key.replaceAll('-', '+').replaceAll('_', '/');

    return Uint8Array.from(atob(base64), (character) => character.codePointAt(0) ?? 0);
}

/** Asks the person, then the push service. Null when the person said no. Call it from a click, or browsers refuse. */
export async function turnOnPush(key: string): Promise<PushAddress | null> {
    if ((await Notification.requestPermission()) !== 'granted') {
        return null;
    }

    await navigator.serviceWorker.register(workerUrl, { scope: '/' });
    const registration = await navigator.serviceWorker.ready;
    const old = await registration.pushManager.getSubscription();
    // Made with a key that the university has changed since, or by somebody else on this computer.
    await old?.unsubscribe();

    const { endpoint, keys } = (await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: toBytes(key) })).toJSON();

    if (endpoint === undefined || keys?.['p256dh'] === undefined || keys['auth'] === undefined) {
        throw new Error('The browser gave no address for push messages.');
    }

    return { endpoint, p256dh: keys['p256dh'], auth: keys['auth'] };
}

/** Only when it is this browser's own address. The server forgets the others by itself. */
export async function turnOffPush(endpoint: string): Promise<void> {
    if (isSupported()) {
        const current = await subscription();

        if (current?.endpoint === endpoint) {
            await current.unsubscribe();
        }
    }
}
