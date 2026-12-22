import type { ReactNode } from 'react';

import { cx } from '@/lib/cx';

import './feedback.css';

interface ProgressBarProps {
    /** Names what is measured: "Course progress". */
    readonly label: string;
    /** 0 to 1. */
    readonly value: number;
    readonly size?: 'md' | 'lg';
}

export function ProgressBar({ label, value, size = 'md' }: ProgressBarProps): ReactNode {
    const percent = Math.round(Math.min(1, Math.max(0, value)) * 100);

    return (
        <span
            className={cx('k-progress', size === 'lg' && 'k-progress--lg')}
            role="progressbar"
            aria-label={label}
            aria-valuenow={percent}
            aria-valuemin={0}
            aria-valuemax={100}
        >
            <span style={{ inlineSize: `${percent}%` }} />
        </span>
    );
}

/** A bar with its value in words: "6 of 10 weeks". */
export function Meter({ label, value, text }: Omit<ProgressBarProps, 'size'> & { readonly text: string }): ReactNode {
    return (
        <div className="k-meter">
            <div className="k-meter__row">
                <span>{label}</span>
                <strong>{text}</strong>
            </div>
            <ProgressBar label={label} value={value} size="lg" />
        </div>
    );
}

/** Three to five stages of a flow. `current` counts from 0. */
export function Steps({ steps, current }: { readonly steps: readonly string[]; readonly current: number }): ReactNode {
    return (
        <ol className="k-steps">
            {steps.map((step, index) => (
                <li key={step} data-state={index < current ? 'done' : undefined} aria-current={index === current ? 'step' : undefined}>
                    {index + 1} · {step}
                </li>
            ))}
        </ol>
    );
}
