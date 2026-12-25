import { router, usePage } from '@inertiajs/react';
import { lazy, Suspense, useEffect, useMemo, useState, useSyncExternalStore, type ReactNode } from 'react';

import { useT } from '@/i18n';
import { findEverywhere } from '@/lib/findEverywhere';
import { loadWhenOnline } from '@/lib/loadWhenOnline';
import { Alert, isIconName, type IconName } from '@/ui';
import type { PaletteGroup, PaletteItem } from '@/ui/CommandPalette';

import { useAppearance } from './appearance';
import { ClassicShell } from './ClassicShell';
import { Drawer } from './Drawer';
import { ModernShell } from './ModernShell';
import { currentKey } from './navigation';
import type { NavItem, SharedProps } from './types';

import './shell.css';

const CommandPalette = lazy(async () => ({ default: (await loadWhenOnline(() => import('@/ui/CommandPalette'))).CommandPalette }));

export interface ShellFrameProps {
    readonly shared: SharedProps;
    readonly current: string | null;
    readonly homeHref: string;
    readonly onOpenMenu: () => void;
    readonly onOpenSearch: () => void;
    readonly children: ReactNode;
}

function subscribeToConnection(notify: () => void): () => void {
    addEventListener('online', notify);
    addEventListener('offline', notify);

    return () => {
        removeEventListener('online', notify);
        removeEventListener('offline', notify);
    };
}

export function OfflineNotice(): ReactNode {
    const t = useT();
    const online = useSyncExternalStore(subscribeToConnection, () => navigator.onLine);

    return online ? null : (
        <Alert tone="warning" title={t('ui.offline_title')}>
            {t('ui.offline_text')}
        </Alert>
    );
}

function toPaletteItem(item: NavItem): PaletteItem {
    const icon: IconName = isIconName(item.icon) ? item.icon : 'file';

    return { key: item.key, label: item.label, icon, href: item.href };
}

/** The frame around every normal page, in the style the person chose. Stays mounted between visits. */
export function AppShell({ children }: { readonly children: ReactNode }): ReactNode {
    const t = useT();
    const { props: shared, url } = usePage();
    const { style } = useAppearance();
    const [overlay, setOverlay] = useState<'menu' | 'search' | null>(null);
    const { navigation } = shared;
    // Work inside a course has an address of its own, such as /quizzes/…, and still belongs to the courses.
    const current = currentKey(navigation, url) ?? ('course' in shared ? currentKey(navigation, '/courses') : null);

    const close = (): void => {
        setOverlay(null);
    };

    useEffect(() => {
        const onKeyDown = (event: KeyboardEvent): void => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                setOverlay('search');
            }
        };

        addEventListener('keydown', onKeyDown);

        return () => {
            removeEventListener('keydown', onKeyDown);
        };
    }, []);

    const groups = useMemo<readonly PaletteGroup[]>(
        () => [
            { key: 'pages', label: t('ui.pages_group'), items: navigation.primary.map(toPaletteItem) },
            ...navigation.sections.map((section) => ({ key: section.key, label: section.label, items: section.items.map(toPaletteItem) })),
        ],
        [navigation, t],
    );

    const Frame = style === 'classic' ? ClassicShell : ModernShell;

    return (
        <>
            <a className="k-skip" href="#main">
                {t('ui.skip_to_content')}
            </a>
            <Frame
                shared={shared}
                current={current}
                homeHref={navigation.primary[0]?.href ?? '/'}
                onOpenMenu={() => {
                    setOverlay('menu');
                }}
                onOpenSearch={() => {
                    setOverlay('search');
                }}
            >
                <main className="k-main" id="main" tabIndex={-1}>
                    <OfflineNotice />
                    {children}
                </main>
            </Frame>
            {overlay === 'menu' ? <Drawer navigation={navigation} current={current} onClose={close} /> : null}
            {overlay === 'search' ? (
                <Suspense fallback={null}>
                    <CommandPalette
                        groups={groups}
                        search={shared.user === null ? undefined : findEverywhere}
                        onClose={close}
                        onOpenItem={(item) => {
                            close();
                            router.visit(item.href);
                        }}
                    />
                </Suspense>
            ) : null}
        </>
    );
}
