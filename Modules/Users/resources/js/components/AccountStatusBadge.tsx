import type { ReactNode } from 'react';

import { Badge, type BadgeTone } from '@/ui';

import type { AccountStatus } from './types';
import { useUsersT } from './useUsersT';

const tones: Readonly<Record<AccountStatus, BadgeTone>> = {
    pending: 'info',
    active: 'success',
    suspended: 'danger',
    archived: 'neutral',
};

export function AccountStatusBadge({ status }: { readonly status: AccountStatus }): ReactNode {
    const t = useUsersT();

    return <Badge tone={tones[status]}>{t(`users.status.${status}`)}</Badge>;
}
