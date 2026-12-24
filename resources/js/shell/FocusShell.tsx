import type { ReactNode } from 'react';

import { OfflineNotice } from './AppShell';

import './shell.css';

/** No navigation and nothing to distract: for quiz attempts and sign-in. */
export function FocusShell({ children }: { readonly children: ReactNode }): ReactNode {
    return (
        <main className="k-main k-main--focus" id="main">
            <OfflineNotice />
            {children}
        </main>
    );
}

/** The thin bar on top of a focused page: what it is on one side, the timer on the other. */
export function FocusBar({ title, end }: { readonly title: ReactNode; readonly end?: ReactNode }): ReactNode {
    return (
        <header className="k-focus-bar">
            <h1 className="k-bar__title">
                <bdi>{title}</bdi>
            </h1>
            {end}
        </header>
    );
}
