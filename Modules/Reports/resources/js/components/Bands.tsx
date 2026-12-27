import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';

import { useReportsT } from './words';

import './reports.css';

/** BandCountData */
export interface Band {
    readonly label: string;
    readonly from: string;
    readonly count: number;
}

/** One bar for each letter, the highest first. Each says its number, so the bars are only for the eye. */
export function Bands({ bands, total }: { readonly bands: readonly Band[]; readonly total: number }): ReactNode {
    const t = useReportsT();
    const { number, percent } = useFormat();
    const longest = Math.max(1, ...bands.map(({ count }) => count));

    return (
        <ul className="k-bands">
            {bands.map(({ label, from, count }) => (
                <li key={label}>
                    <span className="k-bands__name">
                        <bdi>{label}</bdi>
                        {Number(from) === 0 ? null : <span className="k-bands__from">{t('reports.grades.band_from', { percent: `${number(Number(from))}%` })}</span>}
                    </span>
                    <span className="k-bands__track" aria-hidden="true">
                        <span className="k-bands__bar" style={{ inlineSize: `${(count / longest) * 100}%` }} />
                    </span>
                    <span className="k-bands__count">
                        <strong>{number(count)}</strong> <bdi dir="ltr">({percent(count / total)})</bdi>
                    </span>
                </li>
            ))}
        </ul>
    );
}
