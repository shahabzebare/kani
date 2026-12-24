import { useEffect, useRef, type RefObject } from 'react';

import './strip.css';

/** Marks the sides where more is hidden. In right-to-left pages, scrollLeft counts down from 0. */
function markHidden(strip: HTMLElement): void {
    const start = Math.abs(strip.scrollLeft);
    const end = strip.scrollWidth - strip.clientWidth - start;

    strip.toggleAttribute('data-more-before', start > 1);
    strip.toggleAttribute('data-more-after', end > 1);
}

function middle(element: Element): number {
    const { x, width } = element.getBoundingClientRect();

    return x + width / 2;
}

/**
 * For tabs and chips in one line that scrolls sideways on phones: brings the current one into view, and fades the sides
 * where there are more. Put the class k-strip on the same element.
 */
export function useScrollStrip<Strip extends HTMLElement>(current: string): RefObject<Strip | null> {
    const ref = useRef<Strip>(null);

    const shown = useRef<string | null>(null);

    useEffect(() => {
        const strip = ref.current;
        const chosen = strip?.querySelector('[aria-current], [aria-selected="true"], [aria-pressed="true"]');

        // Once for each choice, so that it never pulls the line back while the person scrolls it.
        if (strip !== null && chosen !== null && chosen !== undefined && shown.current !== current) {
            shown.current = current;
            // Not scrollIntoView, which would move the page too.
            strip.scrollLeft += middle(chosen) - middle(strip);
        }
    }, [current]);

    useEffect(() => {
        const strip = ref.current;

        if (strip === null) {
            return undefined;
        }

        const mark = (): void => {
            markHidden(strip);
        };

        mark();
        strip.addEventListener('scroll', mark, { passive: true });
        addEventListener('resize', mark);

        return () => {
            strip.removeEventListener('scroll', mark);
            removeEventListener('resize', mark);
        };
    });

    return ref;
}
