import { useId, useState, type ClipboardEvent, type KeyboardEvent, type ReactNode } from 'react';

import { cx } from '@/lib/cx';

import type { Draft } from './useMarks';

import './gradebook.css';

interface MarkFieldProps {
    /** Names the student and the column. */
    readonly label: string;
    readonly columnId: number;
    readonly points: string | null;
    readonly draft: Draft | undefined;
    readonly onSave: (typed: string) => void;
    /** Gets the lines when more than one mark is pasted. */
    readonly onPasteLines: (lines: readonly string[]) => void;
}

const steps: Readonly<Record<string, number>> = { Enter: 1, ArrowDown: 1, ArrowUp: -1 };

/** The same column in the next or the previous row. */
function focusNext(input: HTMLInputElement, step: number): void {
    const column = [...(input.closest('table')?.querySelectorAll<HTMLInputElement>(`input[data-column="${input.dataset['column'] ?? ''}"]`) ?? [])];
    const next = column[column.indexOf(input) + step];

    if (next === undefined) {
        // Leaving the field is what saves it.
        input.blur();
    } else {
        next.focus();
    }
}

/** One mark to type. Saves when the teacher moves on, with Enter, Tab or the arrows. Escape brings the old mark back. */
export function MarkField({ label, columnId, points, draft, onSave, onPasteLines }: MarkFieldProps): ReactNode {
    const id = useId();
    const [text, setText] = useState<string | null>(null);
    const known = draft?.points ?? points ?? '';
    const isRefused = draft !== undefined && draft.state !== 'saving';

    const onKeyDown = (event: KeyboardEvent<HTMLInputElement>): void => {
        const step = steps[event.key];

        if (event.key === 'Escape') {
            setText(null);
        } else if (step !== undefined) {
            event.preventDefault();
            focusNext(event.currentTarget, event.shiftKey ? -step : step);
        }
    };

    const onPaste = (event: ClipboardEvent<HTMLInputElement>): void => {
        const pasted = event.clipboardData.getData('text/plain').replaceAll('\r', '').replace(/\n+$/, '');

        if (/[\n\t]/.test(pasted)) {
            event.preventDefault();
            onPasteLines(pasted.split('\n'));
        }
    };

    return (
        <span className="k-mark-field">
            <input
                className={cx('k-mark-input', isRefused && 'k-mark-input--refused', draft?.state === 'saving' && 'k-mark-input--saving')}
                aria-label={label}
                aria-invalid={isRefused || undefined}
                aria-describedby={isRefused ? id : undefined}
                data-column={columnId}
                // A text field: number fields refuse Arabic digits and change the mark when the wheel turns.
                type="text"
                inputMode="decimal"
                enterKeyHint="next"
                autoComplete="off"
                dir="ltr"
                maxLength={12}
                placeholder="–"
                value={text ?? known}
                onChange={(event) => {
                    setText(event.target.value);
                }}
                onFocus={(event) => {
                    event.target.select();
                }}
                onKeyDown={onKeyDown}
                onPaste={onPaste}
                onBlur={() => {
                    // A refused mark is sent again even when it is the same.
                    if (text !== null && (text.trim() !== known || isRefused)) {
                        onSave(text.trim());
                    }

                    setText(null);
                }}
            />
            {isRefused ? (
                <span className="k-mark-problem" id={id} role="alert">
                    {draft.message}
                </span>
            ) : null}
        </span>
    );
}
