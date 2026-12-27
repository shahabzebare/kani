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
    /** Tells two results with the same name apart, such as the term. */
    readonly detail?: string;
    /** Course code, student number or shortcut. */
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

interface ServerAnswer {
    readonly groups: readonly PaletteGroup[];
    readonly state: 'idle' | 'searching' | 'failed';
}

const nothing: ServerAnswer = { groups: [], state: 'idle' };

function useServerResults(query: string, search: CommandPaletteProps['search']): ServerAnswer {
    const [found, setFound] = useState<{ readonly query: string; readonly answer: ServerAnswer } | null>(null);

    useEffect(() => {
        if (search === undefined || query.length < 2) {
            return undefined;
        }

        const controller = new AbortController();
        const settle = (answer: ServerAnswer): void => {
            if (!controller.signal.aborted) {
                setFound({ query, answer });
            }
        };
        const timer = setTimeout(() => {
            search(query, controller.signal).then(
                (groups) => {
                    settle({ groups, state: 'idle' });
                },
                () => {
                    // Known pages still work while the search service is unreachable.
                    settle({ groups: [], state: 'failed' });
                },
            );
        }, 200);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [query, search]);

    if (search === undefined || query.length < 2) {
        return nothing;
    }

    // The last results stay while the next ones are on their way, so that the list doesn't jump.
    return found?.query === query ? found.answer : { groups: found?.answer.groups ?? [], state: 'searching' };
}

const emptyText = { idle: 'ui.no_results', searching: 'ui.searching', failed: 'ui.search_failed' } as const;

/** Rendered only while open. Loaded on first use, so it costs nothing until then. */
export function CommandPalette({ onClose, onOpenItem, groups, search }: CommandPaletteProps): ReactNode {
    const t = useT();
    const id = useId();
    const ref = useModal(true, onClose, 'backdrop');
    const [query, setQuery] = useState('');
    // By key, so that results that arrive late don't change what the person has moved to.
    const [active, setActive] = useState<string | null>(null);
    const trimmed = useDeferredValue(query.trim());
    const remote = useServerResults(trimmed, search);

    const local = groups.map((group) => ({ ...group, items: group.items.filter((item) => matchesSearch(item.label, trimmed)) }));
    const shown = [...remote.groups, ...local].map((group) => ({ ...group, items: group.items.slice(0, perGroup) })).filter((group) => group.items.length > 0);
    // Promises courses and people only where the server is asked for them.
    const hint = t(search === undefined ? 'ui.pages_group' : 'ui.search_hint');
    const flat = shown.flatMap((group) => group.items);
    const position = Math.max(0, flat.findIndex((item) => item.key === active));
    const selected = flat[position];
    const optionId = (item: PaletteItem): string => `${id}-${item.key}`;

    const onKeyDown = (event: KeyboardEvent): void => {
        if (event.key === 'Enter' && selected !== undefined) {
            event.preventDefault();
            onOpenItem(selected);

            return;
        }

        const isListKey = event.key === 'ArrowDown' || event.key === 'ArrowUp';
        const next = isListKey ? nextIndex(event.key, position, flat.length) : null;
        const target = next === null ? undefined : flat[next];

        if (target !== undefined) {
            event.preventDefault();
            setActive(target.key);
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
                        setActive(null);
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
                                <span className="k-palette__text">
                                    <bdi>{item.label}</bdi>
                                    {item.detail === undefined ? null : (
                                        <span className="k-palette__detail">
                                            <bdi>{item.detail}</bdi>
                                        </span>
                                    )}
                                </span>
                                {item.hint === undefined ? null : <small dir="ltr">{item.hint}</small>}
                            </div>
                        ))}
                    </div>
                ))}
            </div>
            {flat.length === 0 ? (
                <p className="k-palette__empty" role="status">
                    {t(emptyText[remote.state])}
                </p>
            ) : null}
        </dialog>
    );
}
