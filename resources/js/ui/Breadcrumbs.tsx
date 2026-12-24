import type { ReactNode } from 'react';

import { useT } from '@/i18n';

import { AppLink } from './AppLink';
import { Icon } from './Icon';

import './navigation.css';

export interface Crumb {
    readonly label: string;
    readonly href: string;
}

/** Starts at "My courses" or the section; never includes Home. */
export function Breadcrumbs({ trail, current }: { readonly trail: readonly Crumb[]; readonly current: string }): ReactNode {
    const t = useT();

    return (
        <nav aria-label={t('ui.breadcrumb')}>
            <ol className="k-crumbs">
                {trail.map((crumb) => (
                    <li key={crumb.href}>
                        <AppLink href={crumb.href}>
                            <bdi>{crumb.label}</bdi>
                        </AppLink>
                        <Icon name="chevron-forward" size="sm" />
                    </li>
                ))}
                <li>
                    <bdi aria-current="page">{current}</bdi>
                </li>
            </ol>
        </nav>
    );
}
