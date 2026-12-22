import { useId, useState, type ComponentProps, type ReactNode } from 'react';

import { cx } from '@/lib/cx';

import { Icon } from './Icon';

import './field.css';

export interface FieldText {
    readonly label: string;
    readonly hint?: string | undefined;
    /** Says how to fix it. Inertia form errors can be passed straight in. */
    readonly error?: string | undefined;
    /** Fills its container in place of the usual 340px. */
    readonly wide?: boolean | undefined;
}

interface ControlProps {
    readonly id: string;
    readonly 'aria-invalid': true | undefined;
    readonly 'aria-describedby': string | undefined;
}

type FieldProps = FieldText & {
    readonly id?: string | undefined;
    /** Extra content after the control, such as a character count. */
    readonly after?: ReactNode;
    readonly children: (control: ControlProps) => ReactNode;
};

/** The label, hint and error around any form control. */
export function Field({ id, label, hint, error, wide = false, after, children }: FieldProps): ReactNode {
    const fallbackId = useId();
    const controlId = id ?? fallbackId;
    const noteId = `${controlId}-note`;
    const invalid = error !== undefined && error !== '';
    const described = invalid || hint !== undefined;

    return (
        <div className={cx('k-field', wide && 'k-field--wide', invalid && 'k-field--error')}>
            <label className="k-field__label" htmlFor={controlId}>
                {label}
            </label>
            {children({
                id: controlId,
                'aria-invalid': invalid || undefined,
                'aria-describedby': described ? noteId : undefined,
            })}
            {after}
            {invalid ? (
                <span className="k-field__error" id={noteId}>
                    <Icon name="error" size="sm" />
                    {error}
                </span>
            ) : null}
            {!invalid && hint !== undefined ? (
                <span className="k-field__hint" id={noteId}>
                    {hint}
                </span>
            ) : null}
        </div>
    );
}

const leftToRightTypes: ReadonlySet<string> = new Set(['email', 'url', 'number', 'tel', 'password']);

export function TextField({ label, hint, error, wide, id, className, type = 'text', dir, ...props }: ComponentProps<'input'> & FieldText): ReactNode {
    return (
        <Field id={id} label={label} hint={hint} error={error} wide={wide}>
            {(control) => (
                <input
                    {...props}
                    {...control}
                    type={type}
                    dir={dir ?? (leftToRightTypes.has(type) ? 'ltr' : undefined)}
                    className={cx('k-input', className)}
                />
            )}
        </Field>
    );
}

export interface SelectOption {
    readonly value: string;
    readonly label: string;
    readonly disabled?: boolean;
}

type SelectProps = Omit<ComponentProps<'select'>, 'children'> & FieldText & { readonly options: readonly SelectOption[] };

/** The native control, so phones show their own picker. */
export function Select({ label, hint, error, wide, id, className, options, ...props }: SelectProps): ReactNode {
    return (
        <Field id={id} label={label} hint={hint} error={error} wide={wide}>
            {(control) => (
                <span className="k-select-wrap">
                    <select {...props} {...control} className={cx('k-select', className)}>
                        {options.map((option) => (
                            <option key={option.value} value={option.value} disabled={option.disabled}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                    <Icon name="chevron-down" />
                </span>
            )}
        </Field>
    );
}

/** Shows a character count when `maxLength` is set. */
export function TextArea({
    label,
    hint,
    error,
    wide,
    id,
    className,
    maxLength,
    value,
    defaultValue,
    onChange,
    rows = 4,
    ...props
}: ComponentProps<'textarea'> & FieldText): ReactNode {
    const [typedLength, setTypedLength] = useState(String(defaultValue ?? '').length);
    const length = value === undefined ? typedLength : String(value).length;

    return (
        <Field
            id={id}
            label={label}
            hint={hint}
            error={error}
            wide={wide}
            after={
                maxLength === undefined ? null : (
                    <bdi dir="ltr" className="k-count">
                        {length} / {maxLength}
                    </bdi>
                )
            }
        >
            {(control) => (
                <textarea
                    {...props}
                    {...control}
                    {...(value === undefined ? { defaultValue } : { value })}
                    rows={rows}
                    maxLength={maxLength}
                    onChange={(event) => {
                        setTypedLength(event.target.value.length);
                        onChange?.(event);
                    }}
                    className={cx('k-textarea', className)}
                />
            )}
        </Field>
    );
}
