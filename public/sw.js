/*
 * Shows push messages, and one page that says so when there is no connection.
 *
 * It never keeps or repeats anything else. Phones and computers are shared, so a kept page could show one person's
 * grades to another, and an old exam page could cost a student their answers. The page it keeps is the same for
 * everybody and is fetched without cookies.
 *
 * Browsers run this file as it is, so it is not part of the build.
 */
const store = 'kani-offline';
const offlinePage = '/offline';
const day = 24 * 60 * 60 * 1000;

async function keepOfflinePage() {
    const page = await fetch(offlinePage, { credentials: 'omit', cache: 'no-store' });

    if (page.ok && !page.redirected) {
        await (await caches.open(store)).put(offlinePage, page);
    }
}

/** An update of Kani can bring new texts without a change to this file. */
async function renewOfflinePage() {
    const kept = await (await caches.open(store)).match(offlinePage);
    const age = Date.now() - Date.parse(kept?.headers.get('Date') ?? '');

    if (!(age < day)) {
        await keepOfflinePage();
    }
}

async function openPage(event) {
    try {
        const page = (await event.preloadResponse) ?? (await fetch(event.request));
        event.waitUntil(renewOfflinePage().catch(() => undefined));

        return page;
    } catch {
        return (await (await caches.open(store)).match(offlinePage)) ?? Response.error();
    }
}

self.addEventListener('install', (event) => {
    self.skipWaiting();
    // Push messages matter more than this page, so a failure doesn't stop the installation.
    event.waitUntil(keepOfflinePage().catch(() => undefined));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(Promise.all([self.clients.claim(), self.registration.navigationPreload?.enable()]));
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Only opening a page. Everything inside a page, saving exam answers above all, never passes through here.
    if (request.mode === 'navigate' && request.method === 'GET' && !new URL(request.url).pathname.startsWith('/files/')) {
        event.respondWith(openPage(event));
    }
});

self.addEventListener('push', (event) => {
    let message = {};

    try {
        message = event.data?.json() ?? {};
    } catch {
        // Browsers want to see a notification for every push, so an empty one is better than none.
    }

    event.waitUntil(
        self.registration.showNotification(message.title ?? 'Kani', {
            body: message.body ?? '',
            // A repeated message takes the place of the first.
            tag: message.tag ?? 'kani',
            lang: message.lang ?? '',
            dir: message.dir ?? 'auto',
            icon: '/icons/kani-192.png',
            badge: '/icons/kani-badge-96.png',
            data: { url: message.url ?? '/notifications' },
        }),
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const wanted = new URL(event.notification.data?.url ?? '/notifications', self.location.origin);
    const url = wanted.origin === self.location.origin ? wanted.href : `${self.location.origin}/notifications`;

    event.waitUntil(self.clients.openWindow(url));
});
