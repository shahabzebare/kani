import { useSyncExternalStore } from 'react';

const query = '(min-width: 768px)';

function subscribe(notify: () => void): () => void {
    const media = matchMedia(query);
    media.addEventListener('change', notify);

    return () => {
        media.removeEventListener('change', notify);
    };
}

/** Whether there is room for a grid. Phones get lists instead, and don't carry the hidden grid along. */
export function useIsWide(): boolean {
    return useSyncExternalStore(subscribe, () => matchMedia(query).matches);
}
