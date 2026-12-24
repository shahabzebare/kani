import { useId, useState, type KeyboardEvent, type ReactNode } from 'react';

import { useLocale } from '@/i18n';
import { nextIndex, toVerticalKey } from '@/lib/keyboard';

import { AppLink } from './AppLink';
import { useScrollStrip } from './useScrollStrip';

import './navigation.css';

interface TabItem {
    readonly key: string;
    readonly label: string;
    readonly panel: ReactNode;
}

interface TabsProps {
    readonly label: string;
    readonly items: readonly [TabItem, ...TabItem[]];
    readonly initial?: string;
}

/** Views of one thing that are already on the page. For views with their own address use TabNav. */
export function Tabs({ label, items, initial }: TabsProps): ReactNode {
    const id = useId();
    const { dir } = useLocale();
    const [selected, setSelected] = useState(initial ?? items[0].key);
    const list = useScrollStrip<HTMLDivElement>(selected);
    const current = items.find((item) => item.key === selected) ?? items[0];

    const onKeyDown = (event: KeyboardEvent): void => {
        const next = nextIndex(toVerticalKey(event.key, dir), items.indexOf(current), items.length);
        const item = next === null ? undefined : items[next];

        if (item !== undefined && next !== null) {
            event.preventDefault();
            setSelected(item.key);
            list.current?.querySelectorAll<HTMLElement>('[role="tab"]')[next]?.focus();
        }
    };

    return (
        <div>
            <div ref={list} className="k-tablist k-strip" role="tablist" aria-label={label}>
                {items.map((item) => (
                    <button
                        key={item.key}
                        type="button"
                        role="tab"
                        id={`${id}-${item.key}`}
                        className="k-tablist__tab"
                        aria-selected={item === current}
                        aria-controls={`${id}-panel`}
                        tabIndex={item === current ? 0 : -1}
                        onKeyDown={onKeyDown}
                        onClick={() => {
                            setSelected(item.key);
                        }}
                    >
                        {item.label}
                    </button>
                ))}
            </div>
            <div className="k-tabpanel" role="tabpanel" id={`${id}-panel`} aria-labelledby={`${id}-${current.key}`} tabIndex={0}>
                {current.panel}
            </div>
        </div>
    );
}

interface TabNavProps {
    readonly label: string;
    readonly current: string;
    readonly items: readonly { readonly key: string; readonly label: string; readonly href: string }[];
}

/** Tabs that are links, such as the parts of a course, so each view can be shared and reloaded. */
export function TabNav({ label, current, items }: TabNavProps): ReactNode {
    const strip = useScrollStrip<HTMLElement>(current);

    return (
        <nav ref={strip} className="k-tablist k-strip" aria-label={label}>
            {items.map((item) => (
                <AppLink
                    key={item.key}
                    className="k-tablist__tab"
                    href={item.href}
                    preserveScroll
                    aria-current={item.key === current ? 'page' : undefined}
                >
                    {item.label}
                </AppLink>
            ))}
        </nav>
    );
}
