import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useT } from '@/i18n';
import { IconLink, useToast } from '@/ui';

import type { SharedProps } from './types';
import { useUnread } from './useUnread';
import { UserMenu } from './UserMenu';

/** Notifications and the account, at the end of both top bars. */
export function ShellTools({ shared }: { readonly shared: SharedProps }): ReactNode {
    const t = useT();
    const toast = useToast();
    const { notificationsUrl, unreadUrl, user } = shared;
    const unread = useUnread({
        url: unreadUrl,
        listUrl: notificationsUrl,
        start: shared.unreadNotifications,
        onArrival: () => {
            toast({
                text: t('ui.notification_arrived'),
                icon: 'bell',
                action: {
                    label: t('ui.notification_show'),
                    onSelect: () => {
                        router.visit(notificationsUrl ?? '/');
                    },
                },
            });
        },
    });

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
                    prefetch={false}
                />
            )}
            <UserMenu user={user} />
        </>
    );
}
