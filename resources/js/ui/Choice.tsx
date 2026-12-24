import type { ComponentProps, ReactNode } from 'react';

import { useScrollStrip } from './useScrollStrip';

import './choice.css';

type NativeInput = Omit<ComponentProps<'input'>, 'type' | 'children'>;

interface ChoiceText {
    readonly label: ReactNode;
    readonly hint?: ReactNode;
}

function ChoiceLabel({ label, hint }: ChoiceText): ReactNode {
    return (
        <span className="k-choice__text">
            <span>{label}</span>
            {hint === undefined ? null : <span className="k-choice__hint">{hint}</span>}
        </span>
    );
}

/** For a choice that waits for a Save button. Use Switch when it applies at once. */
export function Checkbox({ label, hint, ...props }: NativeInput & ChoiceText): ReactNode {
    return (
        <label className="k-choice">
            <input {...props} type="checkbox" />
            <ChoiceLabel label={label} hint={hint} />
        </label>
    );
}

/** For two to six options. Past six, use Select. */
export function Radio({ label, hint, ...props }: NativeInput & ChoiceText & { readonly name: string }): ReactNode {
    return (
        <label className="k-choice">
            <input {...props} type="radio" />
            <ChoiceLabel label={label} hint={hint} />
        </label>
    );
}

export function RadioCard({
    label,
    hint,
    picture,
    ...props
}: NativeInput & ChoiceText & { readonly name: string; readonly picture?: ReactNode }): ReactNode {
    return (
        <label className="k-radio-card">
            {picture}
            <span className="k-radio-card__row">
                <input {...props} type="radio" />
                <ChoiceLabel label={label} hint={hint} />
            </span>
        </label>
    );
}

export function ChoiceGroup({ legend, children }: { readonly legend: string; readonly children: ReactNode }): ReactNode {
    return (
        <fieldset className="k-fieldset">
            <legend>{legend}</legend>
            {children}
        </fieldset>
    );
}

/** A setting that applies at once. Label the setting, not the state. */
/** In a table, where the row says what it is for, leave the label out and give an aria-label. */
export function Switch({ label, ...props }: NativeInput & { readonly label?: ReactNode }): ReactNode {
    return (
        <label className="k-switch">
            {/* A native checkbox already reports its own checked state. */}
            {/* oxlint-disable-next-line jsx-a11y/role-has-required-aria-props */}
            <input {...props} type="checkbox" role="switch" />
            {label === undefined ? null : <span>{label}</span>}
        </label>
    );
}

interface FilterChipsProps<Value extends string> {
    readonly label: string;
    readonly value: Value;
    readonly options: readonly { readonly value: Value; readonly label: string }[];
    readonly onChange: (value: Value) => void;
}

/** One quick filter above a list. */
export function FilterChips<Value extends string>({ label, value, options, onChange }: FilterChipsProps<Value>): ReactNode {
    const strip = useScrollStrip<HTMLDivElement>(value);

    return (
        <div ref={strip} className="k-chips k-strip" role="group" aria-label={label}>
            {options.map((option) => (
                <button
                    key={option.value}
                    type="button"
                    className="k-chip"
                    aria-pressed={option.value === value}
                    onClick={() => {
                        onChange(option.value);
                    }}
                >
                    {option.label}
                </button>
            ))}
        </div>
    );
}
