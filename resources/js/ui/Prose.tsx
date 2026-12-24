import type { ReactNode } from 'react';

import './prose.css';

/**
 * Shows a text written in the editor. Only for HTML that the server has cleaned with its
 * RichText contract, never for anything a browser sent.
 */
export function Prose({ html }: { readonly html: string }): ReactNode {
    // The language of the text decides its direction, not the language of the page.
    // The server allows only simple formatting, links and its own images.
    return <div className="k-prose" dir="auto" dangerouslySetInnerHTML={{ __html: html }} />;
}
