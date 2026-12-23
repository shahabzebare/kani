import type { ReactNode } from 'react';

import './gradebook.css';

/** "9 / 10", in this order in every language. */
export function Fraction({ points, max }: { readonly points: string; readonly max: string }): ReactNode {
    return (
        <bdi dir="ltr" className="k-fraction">
            {points} <span>/ {max}</span>
        </bdi>
    );
}
