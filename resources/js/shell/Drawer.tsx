import type { ReactNode } from 'react';

import { useT } from '@/i18n';
import { Brand, IconButton } from '@/ui';
import { useModal } from '@/ui/useModal';

import { NavList } from './NavList';
import type { SharedProps } from './types';

interface DrawerProps {
    readonly navigation: SharedProps['navigation'];
    readonly current: string | null;
    readonly onClose: () => void;
}

/** The full menu on phones and tablets. Rendered only while open. */
export function Drawer({ navigation, current, onClose }: DrawerProps): ReactNode {
    const t = useT();
    const ref = useModal(true, onClose, 'backdrop');

    return (
        <dialog
            ref={ref}
            className="k-drawer"
            aria-label={t('ui.menu')}
        >
            <nav className="k-drawer__panel" aria-label={t('ui.main_navigation')}>
                <div className="k-drawer__head">
                    <Brand />
                    <IconButton icon="close" label={t('ui.close_menu')} onClick={onClose} />
                </div>
                <NavList navigation={navigation} current={current} onNavigate={onClose} />
            </nav>
        </dialog>
    );
}
