import type { ReactNode } from 'react';

import { Badge, type BadgeTone, type IconName } from '@/ui';

import type { SyncStatus } from './types';
import { useSisT } from './words';

const looks: Readonly<Record<SyncStatus, { readonly tone: BadgeTone; readonly icon?: IconName }>> = {
    queued: { tone: 'neutral', icon: 'clock' },
    running: { tone: 'info', icon: 'clock' },
    succeeded: { tone: 'success', icon: 'check' },
    partial: { tone: 'warning', icon: 'warning' },
    failed: { tone: 'danger', icon: 'error' },
    held_for_approval: { tone: 'warning', icon: 'warning' },
    succeeded_without_removals: { tone: 'neutral', icon: 'check' },
};

export function RunStatus({ status }: { readonly status: SyncStatus }): ReactNode {
    const t = useSisT();

    return <Badge {...looks[status]}>{t(`sis.run_status.${status}`)}</Badge>;
}
