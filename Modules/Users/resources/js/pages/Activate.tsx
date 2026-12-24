import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { focusLayout } from '@/shell';
import { AppLink, Button, Form, TextField } from '@/ui';

import { AuthPage } from '../components/AuthPage';
import { PasswordField } from '../components/PasswordField';
import { useUsersT } from '../components/useUsersT';

interface ActivateProps {
    readonly saveUrl: string;
    readonly signInUrl: string;
    readonly minLength: number;
}

/** Where a person with a paper slip chooses their password. */
export default function Activate({ saveUrl, signInUrl, minLength }: ActivateProps): ReactNode {
    const t = useUsersT();
    const { data, setData, post, processing, errors } = useForm({ code: '', password: '', passwordAgain: '' });

    return (
        <AuthPage title={t('users.activate.title')} footer={<p>{t('users.activate.help')}</p>}>
            <Form
                onSubmit={() => {
                    post(saveUrl);
                }}
            >
                <TextField
                    label={t('users.activate.code')}
                    hint={t('users.activate.code_hint')}
                    dir="ltr"
                    wide
                    required
                    inputMode="numeric"
                    autoComplete="one-time-code"
                    className="k-mono"
                    value={data.code}
                    error={errors.code}
                    onChange={(event) => {
                        setData('code', event.target.value);
                    }}
                />
                <PasswordField
                    label={t('users.new_password')}
                    hint={t('users.password_rule', { min: minLength })}
                    autoComplete="new-password"
                    value={data.password}
                    error={errors.password}
                    onChange={(value) => {
                        setData('password', value);
                    }}
                    again={{
                        label: t('users.new_password_again'),
                        value: data.passwordAgain,
                        error: errors.passwordAgain,
                        onChange: (value) => {
                            setData('passwordAgain', value);
                        },
                    }}
                />
                <Button type="submit" variant="primary" size="lg" busyLabel={processing && t('users.saving')}>
                    {t('users.activate.save')}
                </Button>
                <AppLink href={signInUrl}>{t('users.back_to_sign_in')}</AppLink>
            </Form>
        </AuthPage>
    );
}

Activate.layout = focusLayout;
