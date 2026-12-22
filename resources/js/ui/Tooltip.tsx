import { useId, type ReactNode } from 'react';

import './overlay.css';

interface TooltipProps {
    /** One line. Never the only place that holds important information. */
    readonly text: string;
    readonly children: (props: { readonly 'aria-describedby': string }) => ReactNode;
}

export function Tooltip({ text, children }: TooltipProps): ReactNode {
    const id = useId();

    return (
        <span className="k-tooltip-wrap">
            {children({ 'aria-describedby': id })}
            <span className="k-tooltip" role="tooltip" id={id}>
                {text}
            </span>
        </span>
    );
}
