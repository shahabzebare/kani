import type { ComponentProps, ReactNode } from 'react';

import { cx } from '@/lib/cx';

import { AppLink, type AppLinkProps } from './AppLink';
import { Icon, type IconName } from './Icon';

import './button.css';

export type ButtonVariant = 'secondary' | 'primary' | 'ghost' | 'danger';

interface ButtonLook {
    /** Primary appears at most once per view. */
    readonly variant?: ButtonVariant;
    readonly size?: 'sm' | 'md' | 'lg';
    readonly icon?: IconName;
}

function buttonClass(variant: ButtonVariant, size: 'sm' | 'md' | 'lg', className?: string): string {
    return cx('k-btn', variant !== 'secondary' && `k-btn--${variant}`, size !== 'md' && `k-btn--${size}`, className);
}

type ButtonProps = ComponentProps<'button'> &
    ButtonLook & {
        /** While true the button is disabled and shows this text with a spinner, such as "Submitting…". */
        readonly busyLabel?: string | false;
    };

export function Button({
    variant = 'secondary',
    size = 'md',
    icon,
    busyLabel = false,
    disabled,
    className,
    children,
    ...props
}: ButtonProps): ReactNode {
    const busy = busyLabel !== false;

    return (
        <button
            type="button"
            {...props}
            className={buttonClass(variant, size, className)}
            disabled={busy || disabled === true}
            aria-busy={busy || undefined}
        >
            {busy ? <span className="k-spinner" aria-hidden="true" /> : null}
            {!busy && icon !== undefined ? <Icon name={icon} size={size === 'sm' ? 'sm' : 'md'} /> : null}
            {busy ? busyLabel : children}
        </button>
    );
}

type ButtonLinkProps = AppLinkProps & ButtonLook;

/** Looks like a button, but goes to a page. */
export function ButtonLink({ variant = 'secondary', size = 'md', icon, className, children, ...props }: ButtonLinkProps): ReactNode {
    return (
        <AppLink {...props} className={buttonClass(variant, size, className)}>
            {icon === undefined ? null : <Icon name={icon} size={size === 'sm' ? 'sm' : 'md'} />}
            {children}
        </AppLink>
    );
}

type ButtonAnchorProps = Omit<ComponentProps<'a'>, 'href'> & ButtonLook & { readonly href: string };

/** Looks like a button, but goes to an address that isn't a page of the app, such as a file. */
export function ButtonAnchor({ variant = 'secondary', size = 'md', icon, className, children, ...props }: ButtonAnchorProps): ReactNode {
    return (
        <a {...props} className={buttonClass(variant, size, className)}>
            {icon === undefined ? null : <Icon name={icon} size={size === 'sm' ? 'sm' : 'md'} />}
            {children}
        </a>
    );
}

type IconButtonProps = Omit<ComponentProps<'button'>, 'aria-label' | 'children'> & {
    readonly icon: IconName;
    /** Read by screen readers. Include counts: "Notifications, 3 new". */
    readonly label: string;
    /** Shows the unread dot. */
    readonly dot?: boolean;
};

export function IconButton({ icon, label, dot = false, className, ...props }: IconButtonProps): ReactNode {
    return (
        <button type="button" {...props} className={cx('k-icon-btn', className)} aria-label={label}>
            <Icon name={icon} />
            {dot ? <span className="k-dot" /> : null}
        </button>
    );
}

type IconLinkProps = Omit<AppLinkProps, 'aria-label' | 'children'> & Pick<IconButtonProps, 'icon' | 'label' | 'dot'>;

export function IconLink({ icon, label, dot = false, className, ...props }: IconLinkProps): ReactNode {
    return (
        <AppLink {...props} className={cx('k-icon-btn', className)} aria-label={label}>
            <Icon name={icon} />
            {dot ? <span className="k-dot" /> : null}
        </AppLink>
    );
}
