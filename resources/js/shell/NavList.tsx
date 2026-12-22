import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { AppLink, Badge, Icon, isIconName } from '@/ui';

import type { NavItem, SharedProps } from './types';

export function NavIcon({ name }: { readonly name: string }): ReactNode {
    return <Icon name={isIconName(name) ? name : 'file'} />;
}

interface NavListProps {
    readonly navigation: SharedProps['navigation'];
    readonly current: string | null;
    readonly onNavigate?: () => void;
}

/** Every place the person can go, grouped. Used by the sidebar and the drawer. */
export function NavList({ navigation, current, onNavigate }: NavListProps): ReactNode {
    const row = (item: NavItem): ReactNode => <NavRow key={item.key} item={item} current={item.key === current} onNavigate={onNavigate} />;

    return (
        <>
            {navigation.primary.map(row)}
            {navigation.sections.map((section) => (
                <div key={section.key} role="group" aria-label={section.label}>
                    <div className="k-nav-section" aria-hidden="true">
                        {section.label}
                    </div>
                    {section.items.map(row)}
                </div>
            ))}
        </>
    );
}

interface NavRowProps {
    readonly item: NavItem;
    readonly current: boolean;
    readonly onNavigate: (() => void) | undefined;
}

function NavRow({ item, current, onNavigate }: NavRowProps): ReactNode {
    const { number } = useFormat();

    return (
        <AppLink className="k-nav-item" href={item.href} aria-current={current ? 'page' : undefined} {...(onNavigate === undefined ? {} : { onClick: onNavigate })}>
            <NavIcon name={item.icon} />
            <span>{item.label}</span>
            {item.badge === null ? null : <Badge tone="accent">{number(item.badge)}</Badge>}
        </AppLink>
    );
}
