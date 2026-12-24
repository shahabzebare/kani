import { useDeferredValue, useEffect, useId, useState, type KeyboardEvent, type ReactNode } from 'react';

import { useT } from '@/i18n';
import { nextIndex } from '@/lib/keyboard';
import { matchesSearch } from '@/lib/search';

import { Icon, type IconName } from './Icon';
import { useModal } from './useModal';

import './command-palette.css';

export interface PaletteItem {
    readonly key: string;
    readonly label: string;
    readonly icon: IconName;
    /** Course code or shortcut. */
    readonly hint?: string;
    readonly href: string;
}

export interface PaletteGroup {
    readonly key: string;
    readonly label: string;
    readonly items: readonly PaletteItem[];
}

interface CommandPaletteProps {
    readonly onClose: () => void;
    readonly onOpenItem: (item: PaletteItem) => void;
    /** Pages and actions already known in the browser, filtered as you type. */
    readonly groups: readonly PaletteGroup[];
    /** Finds content and people on the server. Runs 200ms after typing stops. */
    readonly search?: ((query: string, signal: AbortSignal) => Promise<readonly PaletteGroup[]>) | undefined;
}

const perGroup = 5;

function useServerResults(query: string, search: CommandPaletteProps['search']): readonly PaletteGroup[] {
    const [found, setFound] = useState<{ readonly query: string; readonly groups: readonly PaletteGroup[] } | null>(null);

    useEffect(() => {
        if (search === undefined || query.length < 2) {
            return undefined;
        }

        const controller = new AbortController();
        const timer = setTimeout(() => {
            search(query, controller.signal).then(
                (groups) => {
                    if (!controller.signal.aborted) {
                        setFound({ query, groups });
                    }
                },
                () => {
                    // Known pages still work while the search service is unreachable.
                },
            );
        }, 200);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [query, search]);

    return found !== null && query.length >= 2 ? found.groups : [];
}

/** Rendered only while open. Loaded on first use, so it costs nothing until then. */
export function CommandPalette({ onClose, onOpenItem, groups, search }: CommandPaletteProps): ReactNode {
    const t = useT();
    const id = useId();
    const ref = useModal(true, onClose, 'backdrop');
    const [query, setQuery] = useState('');
    const [active, setActive] = useState(0);
    const trimmed = useDeferredValue(query.trim());
    const remote = useServerResults(trimmed, search);

    const local = groups.map((group) => ({ ...group, items: group.items.filter((item) => matchesSearch(item.label, trimmed)) }));
    const shown = [...remote, ...local].map((group) => ({ ...group, items: group.items.slice(0, perGroup) })).filter((group) => group.items.length > 0);
    // Promises courses and people only where the server is asked for them.
    const hint = t(search === undefined ? 'ui.pages_group' : 'ui.search_hint');
    const flat = shown.flatMap((group) => group.items);
    const selected = flat[Math.min(active, flat.length - 1)];
    const optionId = (item: PaletteItem): string => `${id}-${item.key}`;

    const onKeyDown = (event: KeyboardEvent): void => {
        if (event.key === 'Enter' && selected !== undefined) {
            event.preventDefault();
            onOpenItem(selected);

            return;
        }

        const isListKey = event.key === 'ArrowDown' || event.key === 'ArrowUp';
        const next = isListKey ? nextIndex(event.key, active, flat.length) : null;
        const target = next === null ? undefined : flat[next];

        if (next !== null && target !== undefined) {
            event.preventDefault();
            setActive(next);
            document.getElementById(optionId(target))?.scrollIntoView({ block: 'nearest' });
        }
    };

    return (
        <dialog
            ref={ref}
            className="k-palette"
            aria-label={t('ui.search')}
        >
            <div className="k-palette__input">
                <Icon name="search" />
                <input
                    type="text"
                    role="combobox"
                    autoComplete="off"
                    enterKeyHint="go"
                    aria-label={hint}
                    placeholder={hint}
                    aria-expanded={flat.length > 0}
                    aria-controls={`${id}-list`}
                    aria-activedescendant={selected === undefined ? undefined : optionId(selected)}
                    value={query}
                    onChange={(event) => {
                        setQuery(event.target.value);
                        setActive(0);
                    }}
                    onKeyDown={onKeyDown}
                />
                <button type="button" className="k-palette__close" aria-label={t('ui.close')} onClick={onClose}>
                    <kbd className="k-kbd">Esc</kbd>
                    <Icon name="close" />
                </button>
            </div>
            <div className="k-palette__list" role="listbox" id={`${id}-list`} aria-label={t('ui.results')}>
                {shown.map((group) => (
                    <div key={group.key} role="group" aria-labelledby={`${id}-g-${group.key}`}>
                        <div className="k-palette__group" id={`${id}-g-${group.key}`}>
                            {group.label}
                        </div>
                        {group.items.map((item) => (
                            <div
                                key={item.key}
                                id={optionId(item)}
                                className="k-palette__item"
                                role="option"
                                aria-selected={item === selected}
                                tabIndex={-1}
                                onClick={() => {
                                    onOpenItem(item);
                                }}
                                onKeyDown={onKeyDown}
                            >
                                <Icon name={item.icon} size="sm" />
                                {item.label}
                                {item.hint === undefined ? null : <small dir="ltr">{item.hint}</small>}
                            </div>
                        ))}
                    </div>
                ))}
            </div>
            {flat.length === 0 ? (
                <p className="k-palette__empty" role="status">
                    {t('ui.no_results')}
                </p>
            ) : null}
        </dialog>
    );
}
