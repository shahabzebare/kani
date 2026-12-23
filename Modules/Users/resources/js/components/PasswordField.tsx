import { useState, type ReactNode } from 'react';

import { Checkbox, Stack, TextField } from '@/ui';

import { useUsersT } from './useUsersT';

interface PasswordFieldProps {
    readonly label: string;
    readonly value: string;
    readonly autoComplete: 'current-password' | 'new-password';
    readonly error?: string | undefined;
    readonly hint?: string;
    readonly onChange: (value: string) => void;
    /** A second password shown and hidden together with this one. */
    readonly again?: { readonly label: string; readonly value: string; readonly error?: string | undefined; readonly onChange: (value: string) => void };
}

export function PasswordField({ label, value, autoComplete, error, hint, onChange, again }: PasswordFieldProps): ReactNode {
    const t = useUsersT();
    const [isShown, setIsShown] = useState(false);
    const type = isShown ? 'text' : 'password';

    return (
        <Stack gap={3}>
            <TextField
                label={label}
                type={type}
                dir="ltr"
                wide
                required
                autoComplete={autoComplete}
                autoCapitalize="none"
                spellCheck={false}
                value={value}
                error={error}
                hint={hint}
                onChange={(event) => {
                    onChange(event.target.value);
                }}
            />
            {again === undefined ? null : (
                <TextField
                    label={again.label}
                    type={type}
                    dir="ltr"
                    wide
                    required
                    autoComplete={autoComplete}
                    autoCapitalize="none"
                    spellCheck={false}
                    value={again.value}
                    error={again.error}
                    onChange={(event) => {
                        again.onChange(event.target.value);
                    }}
                />
            )}
            <Checkbox
                label={t('users.show_password')}
                checked={isShown}
                onChange={(event) => {
                    setIsShown(event.target.checked);
                }}
            />
        </Stack>
    );
}
