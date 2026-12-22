import type { ReactNode } from 'react';

import { useT } from '@/i18n';
import { IconLink } from '@/ui';

import type { SharedProps } from './types';
import { UserMenu } from './UserMenu';

/** Notifications and the account, at the end of both top bars. */
export function ShellTools({ shared }: { readonly shared: SharedProps }): ReactNode {
    const t = useT();
    const { notificationsUrl, unreadNotifications: unread, user } = shared;

    if (user === null) {
        return null;
    }

    return (
        <>
            {notificationsUrl === null ? null : (
                <IconLink
                    icon="bell"
                    href={notificationsUrl}
                    label={unread > 0 ? t('ui.notifications_unread', { count: unread }) : t('ui.notifications')}
                    dot={unread > 0}
                />
            )}
            <UserMenu user={user} />
        </>
    );
}
