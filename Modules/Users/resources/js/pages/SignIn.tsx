import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { focusLayout } from '@/shell';
import { AppLink, Button, Form, TextField } from '@/ui';

import { AuthPage } from '../components/AuthPage';
import { PasswordField } from '../components/PasswordField';
import { useUsersT } from '../components/useUsersT';

interface SignInProps {
    readonly signInUrl: string;
    readonly forgottenPasswordUrl: string;
    readonly activateUrl: string;
}

export default function SignIn({ signInUrl, forgottenPasswordUrl, activateUrl }: SignInProps): ReactNode {
    const t = useUsersT();
    const { data, setData, post, processing, errors, reset } = useForm({ identifier: '', password: '' });

    return (
        <AuthPage title={t('users.sign_in')} footer={<p>{t('users.sign_in_help')}</p>}>
            <Form
                onSubmit={() => {
                    post(signInUrl, {
                        onError: () => {
                            reset('password');
                        },
                    });
                }}
            >
                <TextField
                    label={t('users.identifier')}
                    name="identifier"
                    dir="ltr"
                    wide
                    required
                    autoComplete="username"
                    autoCapitalize="none"
                    spellCheck={false}
                    value={data.identifier}
                    error={errors.identifier}
                    onChange={(event) => {
                        setData('identifier', event.target.value);
                    }}
                />
                <PasswordField
                    label={t('users.password')}
                    autoComplete="current-password"
                    value={data.password}
                    error={errors.password}
                    onChange={(value) => {
                        setData('password', value);
                    }}
                />
                <Button type="submit" variant="primary" size="lg" busyLabel={processing && t('users.signing_in')}>
                    {t('users.sign_in')}
                </Button>
                <AppLink href={forgottenPasswordUrl}>{t('users.forgot_password')}</AppLink>
                <AppLink href={activateUrl}>{t('users.activate.first_time')}</AppLink>
            </Form>
        </AuthPage>
    );
}

SignIn.layout = focusLayout;
