import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { focusLayout } from '@/shell';
import { Alert, Button, ButtonLink, Form } from '@/ui';

import { AuthPage } from '../components/AuthPage';
import { PasswordField } from '../components/PasswordField';
import { useUsersT } from '../components/useUsersT';

interface ChangePasswordProps {
    readonly saveUrl: string;
    /** Null when the person signed in with a temporary password and has to choose their own. */
    readonly cancelUrl: string | null;
    readonly minLength: number;
}

export default function ChangePassword({ saveUrl, cancelUrl, minLength }: ChangePasswordProps): ReactNode {
    const t = useUsersT();
    const { data, setData, put, processing, errors } = useForm({ currentPassword: '', password: '', passwordAgain: '' });

    return (
        <AuthPage title={t('users.change_title')}>
            <Form
                onSubmit={() => {
                    put(saveUrl);
                }}
            >
                {cancelUrl === null ? (
                    <Alert title={t('users.change_forced')} />
                ) : (
                    <PasswordField
                        label={t('users.current_password')}
                        autoComplete="current-password"
                        value={data.currentPassword}
                        error={errors.currentPassword}
                        onChange={(value) => {
                            setData('currentPassword', value);
                        }}
                    />
                )}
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
                    {t('users.save_password')}
                </Button>
                {cancelUrl === null ? null : (
                    <ButtonLink variant="ghost" href={cancelUrl}>
                        {t('ui.cancel')}
                    </ButtonLink>
                )}
            </Form>
        </AuthPage>
    );
}

ChangePassword.layout = focusLayout;
