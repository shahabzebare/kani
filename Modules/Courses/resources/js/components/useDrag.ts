import { useEffect, useEffectEvent, useRef, useState, type PointerEvent } from 'react';

export interface Dragged {
    readonly kind: 'item' | 'section';
    readonly id: number;
}

export interface Drop {
    /** Where an item lands. For a section this is 0. */
    readonly sectionId: number;
    /** Counts the other rows only. */
    readonly place: number;
    /** The row the line is drawn above. Null draws it after the last one. */
    readonly beforeId: number | null;
}

interface Drag {
    readonly dragged: Dragged;
    readonly drop: Drop | null;
}

interface HandleProps {
    readonly onPointerDown: (event: PointerEvent<HTMLElement>) => void;
    readonly onPointerMove: (event: PointerEvent<HTMLElement>) => void;
    readonly onPointerUp: () => void;
    readonly onPointerCancel: () => void;
    readonly onClick: () => void;
}

/** A press that moves less than this is a click. */
const threshold = 5;
const edge = 88;
const scrollStep = 12;

function idOf(row: HTMLElement, kind: Dragged['kind']): number {
    return Number(row.dataset[kind]);
}

function rowsOf(root: ParentNode, { kind, id }: Dragged): readonly HTMLElement[] {
    return [...root.querySelectorAll<HTMLElement>(`[data-${kind}]`)].filter((row) => idOf(row, kind) !== id);
}

function placeAmong(rows: readonly HTMLElement[], y: number): number {
    return rows.filter((row) => {
        const { top, height } = row.getBoundingClientRect();

        return y > top + height / 2;
    }).length;
}

/** Reads the page itself, so it works for any mix of open and closed sections. */
export function findDrop(dragged: Dragged, y: number): Drop | null {
    if (dragged.kind === 'section') {
        const rows = rowsOf(document, dragged);
        // The general section always stays first.
        const place = Math.max(1, placeAmong(rows, y));
        const before = rows[place];

        return { sectionId: 0, place, beforeId: before === undefined ? null : idOf(before, 'section') };
    }

    const section = [...document.querySelectorAll<HTMLElement>('[data-section]')].findLast((row) => row.getBoundingClientRect().top <= y);

    if (section === undefined) {
        return null;
    }

    const rows = rowsOf(section, dragged);
    const place = placeAmong(rows, y);
    const before = rows[place];

    return { sectionId: idOf(section, 'section'), place, beforeId: before === undefined ? null : idOf(before, 'item') };
}

interface DragOptions {
    readonly onDrop: (dragged: Dragged, drop: Drop) => void;
    /** The handle was pressed without moving, or with the keyboard. */
    readonly onPress: (dragged: Dragged) => void;
}

/** Dragging with a mouse, a finger or a pen. Browsers' own drag and drop doesn't work on phones. */
export function useDrag({ onDrop, onPress }: DragOptions): { readonly drag: Drag | null; readonly handle: (dragged: Dragged) => HandleProps } {
    const [drag, setDrag] = useState<Drag | null>(null);
    const press = useRef<{ readonly dragged: Dragged; readonly startY: number; y: number; moved: boolean } | null>(null);
    const skipClick = useRef(false);
    const dragging = drag !== null;

    const stop = (): void => {
        press.current = null;
        setDrag(null);
    };

    const follow = useEffectEvent(() => {
        const current = press.current;

        if (current === null) {
            return;
        }

        if (current.y < edge) {
            scrollBy(0, -scrollStep);
        } else if (current.y > innerHeight - edge) {
            scrollBy(0, scrollStep);
        } else {
            return;
        }

        setDrag({ dragged: current.dragged, drop: findDrop(current.dragged, current.y) });
    });

    const cancel = useEffectEvent((event: KeyboardEvent) => {
        if (event.key === 'Escape') {
            stop();
        }
    });

    useEffect(() => {
        if (!dragging) {
            return undefined;
        }

        const timer = setInterval(() => {
            follow();
        }, 16);
        const onKeyDown = (event: KeyboardEvent): void => {
            cancel(event);
        };
        addEventListener('keydown', onKeyDown);

        return () => {
            clearInterval(timer);
            removeEventListener('keydown', onKeyDown);
        };
    }, [dragging]);

    return {
        drag,
        handle: (dragged) => ({
            onPointerDown: (event) => {
                if (event.button !== 0) {
                    return;
                }

                event.currentTarget.setPointerCapture(event.pointerId);
                skipClick.current = false;
                press.current = { dragged, startY: event.clientY, y: event.clientY, moved: false };
            },
            onPointerMove: (event) => {
                const current = press.current;

                if (current === null || (!current.moved && Math.abs(event.clientY - current.startY) < threshold)) {
                    return;
                }

                current.moved = true;
                current.y = event.clientY;
                skipClick.current = true;
                setDrag({ dragged, drop: findDrop(dragged, event.clientY) });
            },
            onPointerUp: () => {
                const current = press.current;
                stop();

                if (current?.moved === true) {
                    const drop = findDrop(dragged, current.y);

                    if (drop !== null) {
                        onDrop(dragged, drop);
                    }
                }
            },
            onPointerCancel: stop,
            onClick: () => {
                if (!skipClick.current) {
                    onPress(dragged);
                }

                skipClick.current = false;
            },
        }),
    };
}
