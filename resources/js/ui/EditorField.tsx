import { lazy, Suspense, useId, type ReactNode } from 'react';

import { cx } from '@/lib/cx';
import { loadWhenOnline } from '@/lib/loadWhenOnline';

import { Icon } from './Icon';
import { Skeleton } from './Skeleton';

import './editor.css';
import './field.css';
import './prose.css';

// Large, and only people who write need it.
const RichTextEditor = lazy(async () => ({ default: (await loadWhenOnline(() => import('./RichTextEditor'))).RichTextEditor }));

interface EditorFieldProps {
    readonly label: string;
    /** The starting text. The editor keeps its own copy from then on. */
    readonly value: string;
    readonly onChange: (html: string) => void;
    /** Adds images and tables, and more room. For a page, not for a short description. */
    readonly full?: boolean;
    readonly hint?: string;
    readonly error?: string | undefined;
}

/** Formatted text. The server cleans what comes out of it. */
export function EditorField({ label, value, onChange, full = false, hint, error }: EditorFieldProps): ReactNode {
    const id = useId();
    const invalid = error !== undefined && error !== '';

    return (
        <div className={cx('k-field k-field--wide', invalid && 'k-field--error')}>
            <span className="k-field__label" id={id}>
                {label}
            </span>
            <Suspense fallback={<Skeleton />}>
                <RichTextEditor labelledBy={id} value={value} onChange={onChange} full={full} />
            </Suspense>
            {invalid ? (
                <span className="k-field__error" role="alert">
                    <Icon name="error" size="sm" />
                    {error}
                </span>
            ) : null}
            {!invalid && hint !== undefined ? <span className="k-field__hint">{hint}</span> : null}
        </div>
    );
}
