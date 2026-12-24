/** Lets public/sw.js answer when there is no connection. Waits until the page has loaded, so it slows nothing down. */
export function registerWorker(): void {
    if (!('serviceWorker' in navigator)) {
        return;
    }

    addEventListener(
        'load',
        () => {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {
                // Private windows and managed devices can refuse it. Kani works without.
            });
        },
        { once: true },
    );
}
