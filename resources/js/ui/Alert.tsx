import type { ReactNode } from 'react';

import { Icon, type IconName } from './Icon';

import './alert.css';

export type AlertTone = 'info' | 'success' | 'warning' | 'danger';

const icons: Readonly<Record<AlertTone, IconName>> = {
    info: 'info',
    success: 'check',
    warning: 'clock',
    danger: 'error',
};

interface AlertProps {
    readonly tone?: AlertTone;
    readonly icon?: IconName;
    /** The fact: "Submitted at 21:14". */
    readonly title: string;
    /** The next step or the reassurance. */
    readonly children?: ReactNode;
}

export function Alert({ tone = 'info', icon = icons[tone], title, children }: AlertProps): ReactNode {
    return (
        <div className={`k-alert k-alert--${tone}`} role={tone === 'danger' ? 'alert' : 'status'}>
            <Icon name={icon} />
            <div>
                <p className="k-alert__title">
                    <bdi>{title}</bdi>
                </p>
                {children === undefined ? null : <div>{children}</div>}
            </div>
        </div>
    );
}
