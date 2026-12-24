import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { AppShell } from './AppShell';
import { FocusShell } from './FocusShell';

/** The normal frame, or none for a guest, who has no places to go to. */
export function ErrorShell({ children }: { readonly children: ReactNode }): ReactNode {
    const Shell = usePage().props.user === null ? FocusShell : AppShell;

    return <Shell>{children}</Shell>;
}
