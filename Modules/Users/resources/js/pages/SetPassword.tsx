import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { focusLayout } from '@/shell';
import { Alert, Button, ButtonLink, Form, Stack } from '@/ui';

import { AuthPage } from '../components/AuthPage';
import { PasswordField } from '../components/PasswordField';
import { useUsersT } from '../components/useUsersT';

interface SetPasswordProps {
    /** Null when the link no longer works. */
    readonly saveUrl: string | null;
    readonly forgottenPasswordUrl: string;
    readonly isNewAccount: boolean;
    readonly minLength: number;
}

export default function SetPassword({ saveUrl, forgottenPasswordUrl, isNewAccount, minLength }: SetPasswordProps): ReactNode {
    const t = useUsersT();
    const { data, setData, post, processing, errors } = useForm({ password: '', passwordAgain: '' });

    return (
        <AuthPage title={t(isNewAccount ? 'users.activate_title' : 'users.set_title')}>
            {saveUrl === null ? (
                <Stack>
                    <Alert tone="warning" title={t('users.link_expired')}>
                        {t('users.link_expired_text')}
                    </Alert>
                    <ButtonLink href={forgottenPasswordUrl}>{t('users.new_link')}</ButtonLink>
                </Stack>
            ) : (
                <Form
                    onSubmit={() => {
                        post(saveUrl);
                    }}
                >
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
                </Form>
            )}
        </AuthPage>
    );
}

SetPassword.layout = focusLayout;
