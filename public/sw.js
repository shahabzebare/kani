/*
 * Shows push messages and opens the page behind them. It keeps nothing for offline use.
 * Browsers run this file as it is, so it is not part of the build.
 */
self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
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
