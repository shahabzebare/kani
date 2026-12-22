import type { ReactNode } from 'react';

import { useFormat, useT } from '@/i18n';

import { AppLink } from './AppLink';
import { Icon } from './Icon';

import './navigation.css';

interface PaginationProps {
    readonly page: number;
    readonly perPage: number;
    readonly total: number;
    /** Keeps the page in the address: `(page) => `?page=${page}``. */
    readonly hrefFor: (page: number) => string;
}

/** The first, the last, and one page either side of the current one. */
export function pageNumbers(page: number, last: number): readonly (number | 'gap-before' | 'gap-after')[] {
    const wanted = [1, page - 1, page, page + 1, last].filter((value) => value >= 1 && value <= last);
    const numbers = [...new Set(wanted)].toSorted((a, b) => a - b);

    return numbers.flatMap((value, index) => {
        const previous = numbers[index - 1];

        if (previous === undefined || value - previous === 1) {
            return [value];
        }

        if (value - previous === 2) {
            return [value - 1, value];
        }

        return [value > page ? ('gap-after' as const) : ('gap-before' as const), value];
    });
}

export function Pagination({ page, perPage, total, hrefFor }: PaginationProps): ReactNode {
    const t = useT();
    const { number } = useFormat();
    const last = Math.max(1, Math.ceil(total / perPage));

    return (
        <nav className="k-pages" aria-label={t('ui.pages')}>
            <span className="k-pages__info">
                {t('ui.showing', {
                    from: number(total === 0 ? 0 : (page - 1) * perPage + 1),
                    to: number(Math.min(page * perPage, total)),
                    total: number(total),
                })}
            </span>
            {page > 1 ? (
                <AppLink className="k-page" href={hrefFor(page - 1)} aria-label={t('ui.previous_page')} preserveScroll>
                    <Icon name="chevron-back" size="sm" />
                </AppLink>
            ) : null}
            {pageNumbers(page, last).map((item) =>
                typeof item === 'string' ? (
                    <span key={item} className="k-page" aria-hidden="true">
                        …
                    </span>
                ) : (
                    <AppLink key={item} className="k-page" href={hrefFor(item)} aria-current={item === page ? 'page' : undefined} preserveScroll>
                        {item}
                    </AppLink>
                ),
            )}
            {page < last ? (
                <AppLink className="k-page" href={hrefFor(page + 1)} aria-label={t('ui.next_page')} preserveScroll>
                    <Icon name="chevron-forward" size="sm" />
                </AppLink>
            ) : null}
        </nav>
    );
}
