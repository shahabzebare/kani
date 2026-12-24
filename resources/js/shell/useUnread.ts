import { router } from '@inertiajs/react';
import { useEffect, useEffectEvent, useState } from 'react';

const every = 60_000;

function readCount(answer: unknown): number | null {
    return typeof answer === 'object' && answer !== null && 'unread' in answer && typeof answer.unread === 'number' ? answer.unread : null;
}

interface Options {
    /** Answers { unread: 3 }. Null when there is nothing to ask. */
    readonly url: string | null;
    /** What happens on these pages changes the number. */
    readonly listUrl: string | null;
    readonly start: number;
    /** More than the last time. */
    readonly onArrival: () => void;
}

/** The number of unread notifications. Asks once a minute, and only while somebody looks at the page. */
export function useUnread({ url, listUrl, start, onArrival }: Options): number {
    const [unread, setUnread] = useState<number | null>(null);

    const receive = useEffectEvent((count: number) => {
        if (unread !== null && count > unread) {
            onArrival();
        }

        setUnread(count);
    });

    useEffect(() => {
        if (url === null) {
            return undefined;
        }

        const stop = new AbortController();
        let wasOnList = false;

        const ask = async (): Promise<void> => {
            if (document.visibilityState !== 'visible') {
                return;
            }

            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: stop.signal });
                const count = response.ok ? readCount(await response.json()) : null;

                if (count !== null) {
                    receive(count);
                }
            } catch {
                // No connection. The next minute brings another try.
            }
        };

        const onVisible = (): void => {
            void ask();
        };

        void ask();
        const timer = setInterval(onVisible, every);
        document.addEventListener('visibilitychange', onVisible);
        const stopListening = router.on('success', (event) => {
            const isOnList = listUrl !== null && event.detail.page.url.startsWith(listUrl);

            if (isOnList || wasOnList) {
                void ask();
            }

            wasOnList = isOnList;
        });

        return () => {
            stop.abort();
            clearInterval(timer);
            document.removeEventListener('visibilitychange', onVisible);
            stopListening();
        };
    }, [listUrl, url]);

    return unread ?? start;
}
