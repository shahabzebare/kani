import type { ReactNode } from 'react';

import './reports.css';

/** Says on the page itself what counts and what doesn't, so that nobody reads more into a list than it knows. */
export function Meaning({ children }: { readonly children: ReactNode }): ReactNode {
    return <p className="k-report-meaning">{children}</p>;
}
