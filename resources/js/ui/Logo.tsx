import type { ReactNode } from 'react';

import { useLocale } from '@/i18n';

import './logo.css';

const inkDots = [
    [10.5, 6],
    [10.5, 15],
    [10.5, 24],
    [10.5, 33],
    [10.5, 42],
    [28.5, 15],
    [37.5, 6],
    [28.5, 33],
    [37.5, 42],
] as const;

/** The k in ten dots. Exactly one dot is brick. Never mirrored. */
export function LogoMark({ className = 'k-mark' }: { readonly className?: string }): ReactNode {
    return (
        <svg className={className} viewBox="0 0 48 48" aria-hidden="true">
            {inkDots.map(([x, y]) => (
                <circle key={`${x}-${y}`} className="k-mark-ink" cx={x} cy={y} r="3.7" />
            ))}
            <circle className="k-mark-source" cx="19.5" cy="24" r="3.7" />
        </svg>
    );
}

/** The mark with the name in the reader's script. */
export function Brand(): ReactNode {
    const { dir } = useLocale();

    return (
        <span className="k-brand">
            <LogoMark />
            <span>{dir === 'rtl' ? 'کانی' : 'kani'}</span>
        </span>
    );
}
