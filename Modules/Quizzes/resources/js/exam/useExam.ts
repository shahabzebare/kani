import { useEffect, useState, useSyncExternalStore } from 'react';

import { createJournal } from './journal';
import { createSend } from './send';
import { createSession, type ExamSession, type ExamState } from './session';
import type { AttemptPage } from './types';

/** One session for as long as the page is open. Give the component a key, so that a new token gets a new one. */
export function useExam(attempt: AttemptPage): readonly [ExamState, ExamSession] {
    const [session] = useState(() => createSession({ attempt, send: createSend(attempt), journal: createJournal(attempt.id) }));
    const state = useSyncExternalStore(session.subscribe, session.getState);

    useEffect(() => session.start(), [session]);

    useEffect(() => {
        const now = (): void => {
            session.flush();
        };
        // Phones close pages in the background without another event.
        const onHide = (): void => {
            if (document.visibilityState === 'hidden') {
                session.flush(true);
            } else {
                session.flush();
            }
        };
        const onUnload = (event: BeforeUnloadEvent): void => {
            if (!['saved', 'stale', 'submitted'].includes(session.getState().status)) {
                session.flush(true);
                event.preventDefault();
            }
        };

        addEventListener('online', now);
        addEventListener('beforeunload', onUnload);
        document.addEventListener('visibilitychange', onHide);

        return () => {
            removeEventListener('online', now);
            removeEventListener('beforeunload', onUnload);
            document.removeEventListener('visibilitychange', onHide);
        };
    }, [session]);

    return [state, session];
}
