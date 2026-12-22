import { useEffect, useId, useLayoutEffect, useRef, useState, type KeyboardEvent, type ReactNode, type RefObject } from 'react';

import { cx } from '@/lib/cx';
import { nextIndex } from '@/lib/keyboard';

import { AppLink } from './AppLink';
import { IconButton } from './Button';
import { Icon, type IconName } from './Icon';

import './overlay.css';

interface MenuAction {
    readonly key: string;
    readonly label: string;
    readonly icon?: IconName;
    /** Destructive actions go last. */
    readonly danger?: boolean;
    /** Draws a line above this item. */
    readonly separated?: boolean;
}

export type MenuItem = MenuAction & ({ readonly href: string } | { readonly onSelect: () => void });

export interface MenuTriggerProps {
    readonly ref: RefObject<HTMLButtonElement | null>;
    readonly 'aria-haspopup': 'menu';
    readonly 'aria-expanded': boolean;
    readonly 'aria-controls': string | undefined;
    readonly onClick: () => void;
}

interface MenuProps {
    /** Names what the actions apply to: "Assignment 2". */
    readonly label: string;
    readonly items: readonly MenuItem[];
    /** Defaults to the "more" icon button. */
    readonly trigger?: (props: MenuTriggerProps) => ReactNode;
}

const edge = 8;

/** Placed with fixed coordinates so that scrolling tables and cards never cut it off. */
function place(menu: HTMLElement, trigger: HTMLElement): void {
    const anchor = trigger.getBoundingClientRect();
    const { offsetHeight: height, offsetWidth: width } = menu;
    const rtl = getComputedStyle(trigger).direction === 'rtl';
    const below = anchor.bottom + 4;
    const top = below + height > innerHeight - edge ? Math.max(edge, anchor.top - height - 4) : below;
    const start = rtl ? anchor.left : anchor.right - width;
    const x = Math.min(Math.max(edge, start), innerWidth - width - edge);

    menu.style.insetBlockStart = `${top}px`;
    menu.style.insetInlineStart = `${rtl ? innerWidth - x - width : x}px`;
}

export function Menu({ label, items, trigger }: MenuProps): ReactNode {
    const id = useId();
    const [open, setOpen] = useState(false);
    const triggerRef = useRef<HTMLButtonElement>(null);
    const menuRef = useRef<HTMLDivElement>(null);

    const close = (): void => {
        setOpen(false);
        triggerRef.current?.focus();
    };

    useLayoutEffect(() => {
        if (open && menuRef.current !== null && triggerRef.current !== null) {
            place(menuRef.current, triggerRef.current);
            menuRef.current.querySelector<HTMLElement>('[role="menuitem"]')?.focus({ preventScroll: true });
        }
    }, [open]);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const dismiss = (event: Event): void => {
            const target = event.target instanceof Node ? event.target : null;

            if (menuRef.current?.contains(target) !== true && triggerRef.current?.contains(target) !== true) {
                setOpen(false);
            }
        };

        document.addEventListener('pointerdown', dismiss);
        document.addEventListener('scroll', dismiss, true);
        addEventListener('resize', dismiss);

        return () => {
            document.removeEventListener('pointerdown', dismiss);
            document.removeEventListener('scroll', dismiss, true);
            removeEventListener('resize', dismiss);
        };
    }, [open]);

    const onKeyDown = (event: KeyboardEvent<HTMLDivElement>): void => {
        if (event.key === 'Escape') {
            event.stopPropagation();
            event.preventDefault();
            close();

            return;
        }

        if (event.key === 'Tab') {
            setOpen(false);

            return;
        }

        const rows = [...event.currentTarget.querySelectorAll<HTMLElement>('[role="menuitem"]')];
        const next = nextIndex(event.key, rows.findIndex((row) => row === document.activeElement), rows.length);

        if (next !== null) {
            event.preventDefault();
            rows[next]?.focus();
        }
    };

    const triggerProps: MenuTriggerProps = {
        ref: triggerRef,
        'aria-haspopup': 'menu',
        'aria-expanded': open,
        'aria-controls': open ? id : undefined,
        onClick: () => {
            setOpen(!open);
        },
    };

    return (
        <>
            {/* The trigger only attaches the ref to its button. It never reads it. */}
            {/* oxlint-disable-next-line react/refs */}
            {trigger === undefined ? <IconButton icon="more" label={label} {...triggerProps} /> : trigger(triggerProps)}
            {open ? (
                <div ref={menuRef} className="k-menu" role="menu" id={id} aria-label={label} tabIndex={-1} onKeyDown={onKeyDown}>
                    {items.map((item) => (
                        <MenuRow key={item.key} item={item} onDone={close} />
                    ))}
                </div>
            ) : null}
        </>
    );
}

function MenuRow({ item, onDone }: { readonly item: MenuItem; readonly onDone: () => void }): ReactNode {
    const className = cx('k-menu__item', item.danger === true && 'k-menu__item--danger');
    const content = (
        <>
            {item.icon === undefined ? null : <Icon name={item.icon} />}
            {item.label}
        </>
    );

    return (
        <>
            {item.separated === true ? <div className="k-menu__sep" role="separator" /> : null}
            {'href' in item ? (
                <AppLink role="menuitem" tabIndex={-1} className={className} href={item.href} onClick={onDone}>
                    {content}
                </AppLink>
            ) : (
                <button
                    type="button"
                    role="menuitem"
                    tabIndex={-1}
                    className={className}
                    onClick={() => {
                        onDone();
                        item.onSelect();
                    }}
                >
                    {content}
                </button>
            )}
        </>
    );
}
