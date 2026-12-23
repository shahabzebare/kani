import { useId, type CSSProperties, type ReactNode } from 'react';

import { cx } from '@/lib/cx';

import './layout.css';

type Space = 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8;

/** Custom properties are how a prop reaches the stylesheet; no raw style values elsewhere. */
export function cssVars(vars: Readonly<Record<`--k-${string}`, string>>): CSSProperties {
    return vars;
}

interface FlowProps {
    /** A step on the 4px spacing scale. */
    readonly gap?: Space;
    readonly children: ReactNode;
}

export function Stack({ gap = 5, children }: FlowProps): ReactNode {
    return (
        <div className="k-stack" style={cssVars({ '--k-gap': `var(--space-${gap})` })}>
            {children}
        </div>
    );
}

export function Row({ gap = 3, between = false, children }: FlowProps & { readonly between?: boolean }): ReactNode {
    return (
        <div className={cx('k-row', between && 'k-row--between')} style={cssVars({ '--k-gap': `var(--space-${gap})` })}>
            {children}
        </div>
    );
}

/** As many equal columns as fit. */
export function Grid({ min = 256, children }: { readonly min?: number; readonly children: ReactNode }): ReactNode {
    return (
        <div className="k-grid" style={cssVars({ '--k-min': `${min}px` })}>
            {children}
        </div>
    );
}

/** Main column with a side column from 1024px; the side column goes below on phones. */
export function Columns({ side, children }: { readonly side: ReactNode; readonly children: ReactNode }): ReactNode {
    return (
        <div className="k-columns">
            <Stack>{children}</Stack>
            <Stack>{side}</Stack>
        </div>
    );
}

interface CardProps {
    readonly title: string;
    readonly action?: ReactNode;
    /** Rows that draw their own padding, such as a list of links. */
    readonly flush?: boolean;
    readonly children: ReactNode;
}

export function Card({ title, action, flush = false, children }: CardProps): ReactNode {
    const titleId = useId();

    return (
        <section className="k-card" aria-labelledby={titleId}>
            <div className="k-card__head">
                <h2 className="k-card__title" id={titleId}>
                    {title}
                </h2>
                {action}
            </div>
            {flush ? children : <div className="k-card__body">{children}</div>}
        </section>
    );
}

interface PageHeaderProps {
    readonly title: string;
    readonly meta?: ReactNode;
    readonly actions?: ReactNode;
}

export function PageHeader({ title, meta, actions }: PageHeaderProps): ReactNode {
    return (
        <div className="k-page-head">
            <div>
                <h1 className="k-page-head__title">{title}</h1>
                {meta === undefined ? null : <div className="k-page-head__meta">{meta}</div>}
            </div>
            {actions}
        </div>
    );
}

/** Codes, IDs, emails and file names stay left-to-right inside right-to-left text. */
export function Code({ children }: { readonly children: string }): ReactNode {
    return (
        <bdi dir="ltr" className="k-mono">
            {children}
        </bdi>
    );
}
