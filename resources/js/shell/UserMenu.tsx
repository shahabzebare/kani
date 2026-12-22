import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useT } from '@/i18n';
import { Avatar, Menu, type MenuItem } from '@/ui';

import type { ShellUser } from './types';

export function UserMenu({ user }: { readonly user: ShellUser }): ReactNode {
    const t = useT();

    const { logoutUrl, name, profileUrl, settingsUrl } = user;
    const items: MenuItem[] = [];

    if (profileUrl !== null) {
        items.push({ key: 'profile', label: t('ui.profile'), icon: 'users', href: profileUrl });
    }

    if (settingsUrl !== null) {
        items.push({ key: 'settings', label: t('ui.settings'), icon: 'settings', href: settingsUrl });
    }

    if (logoutUrl !== null) {
        items.push({
            key: 'sign-out',
            label: t('ui.sign_out'),
            separated: items.length > 0,
            onSelect: () => {
                router.post(logoutUrl);
            },
        });
    }

    if (items.length === 0) {
        return <Avatar name={name} initials={user.initials} />;
    }

    return (
        <Menu
            label={name}
            items={items}
            trigger={(props) => (
                <button type="button" className="k-user" aria-label={t('ui.account_menu', { name })} {...props}>
                    <Avatar name={name} initials={user.initials} />
                </button>
            )}
        />
    );
}
