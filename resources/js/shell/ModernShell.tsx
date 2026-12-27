import type { ReactNode } from 'react';

import { useT } from '@/i18n';
import { AppLink, Brand, Icon, IconButton, Menu, isIconName } from '@/ui';

import type { ShellFrameProps } from './AppShell';
import { NavIcon } from './NavList';
import { phoneTabs } from './navigation';
import { ShellTools } from './ShellTools';

const barLimit = 5;

/** A top bar with tabs and search. On phones the tabs move to the bottom of the screen. */
export function ModernShell({ shared, current, homeHref, onOpenMenu, onOpenSearch, children }: ShellFrameProps): ReactNode {
    const t = useT();
    const { primary, sections } = shared.navigation;
    const { tabs, more } = phoneTabs(primary, sections);
    const overflow = [...primary.slice(barLimit), ...sections.flatMap((section) => section.items)];

    return (
        <div className="k-modern">
            <header className="k-topbar">
                <AppLink className="k-topbar__brand" href={homeHref} aria-label="Kani">
                    <Brand />
                </AppLink>
                <nav className="k-tabs" aria-label={t('ui.main_navigation')}>
                    {primary.slice(0, barLimit).map((item) => (
                        <AppLink key={item.key} className="k-tab" href={item.href} aria-current={item.key === current ? 'page' : undefined}>
                            {item.label}
                        </AppLink>
                    ))}
                    {overflow.length === 0 ? null : (
                        <Menu
                            label={t('ui.more')}
                            items={overflow.map((item) => ({
                                key: item.key,
                                label: item.label,
                                href: item.href,
                                icon: isIconName(item.icon) ? item.icon : ('file' as const),
                            }))}
                            trigger={(props) => (
                                <button type="button" className="k-tab" {...props}>
                                    {t('ui.more')}
                                    <Icon name="chevron-down" size="sm" />
                                </button>
                            )}
                        />
                    )}
                </nav>
                <button type="button" className="k-search" onClick={onOpenSearch}>
                    <Icon name="search" size="sm" />
                    <span>{t(shared.user === null ? 'ui.pages_group' : 'ui.search_hint')}</span>
                    <kbd className="k-search__key" dir="ltr">
                        Ctrl K
                    </kbd>
                </button>
                <IconButton className="k-below-desktop k-push-end" icon="search" label={t('ui.search')} onClick={onOpenSearch} />
                <ShellTools shared={shared} />
            </header>
            {children}
            <nav className="k-tabbar" aria-label={t('ui.main_navigation')}>
                {tabs.map((item) => (
                    <AppLink key={item.key} className="k-tabbar__tab" href={item.href} aria-current={item.key === current ? 'page' : undefined}>
                        <NavIcon name={item.icon} />
                        <span>{item.label}</span>
                    </AppLink>
                ))}
                {more ? (
                    <button type="button" className="k-tabbar__tab" onClick={onOpenMenu}>
                        <Icon name="menu" />
                        <span>{t('ui.more')}</span>
                    </button>
                ) : null}
            </nav>
        </div>
    );
}
