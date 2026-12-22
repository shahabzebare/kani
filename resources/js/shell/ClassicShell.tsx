import type { ReactNode } from 'react';

import { useT } from '@/i18n';
import { AppLink, Brand, IconButton } from '@/ui';

import { NavList } from './NavList';
import type { ShellFrameProps } from './AppShell';
import { ShellTools } from './ShellTools';

/** Close to Moodle: a sidebar with every place, and a short bar above the page. */
export function ClassicShell({ shared, current, homeHref, onOpenMenu, onOpenSearch, children }: ShellFrameProps): ReactNode {
    const t = useT();

    return (
        <div className="k-classic">
            <nav className="k-sidebar" aria-label={t('ui.main_navigation')}>
                <AppLink className="k-sidebar__brand" href={homeHref} aria-label="Kani">
                    <Brand />
                </AppLink>
                <NavList navigation={shared.navigation} current={current} />
            </nav>
            <div className="k-classic__main">
                <header className="k-bar">
                    <IconButton className="k-below-desktop" icon="menu" label={t('ui.open_menu')} onClick={onOpenMenu} />
                    <span className="k-bar__title">{shared.university.name}</span>
                    <IconButton icon="search" label={t('ui.search')} onClick={onOpenSearch} />
                    <ShellTools shared={shared} />
                </header>
                {children}
            </div>
        </div>
    );
}
