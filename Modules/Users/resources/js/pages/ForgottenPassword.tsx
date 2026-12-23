import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { focusLayout } from '@/shell';
import { Alert, AppLink, Button, Form, TextField } from '@/ui';

import { AuthPage } from '../components/AuthPage';
import { useUsersT } from '../components/useUsersT';

interface ForgottenPasswordProps {
    readonly sendUrl: string;
    readonly signInUrl: string;
    readonly isSent: boolean;
}

export default function ForgottenPassword({ sendUrl, signInUrl, isSent }: ForgottenPasswordProps): ReactNode {
    const t = useUsersT();
    const { data, setData, post, processing, errors } = useForm({ identifier: '' });

    return (
        <AuthPage title={t('users.forgot_title')} footer={<AppLink href={signInUrl}>{t('users.back_to_sign_in')}</AppLink>}>
            {isSent ? (
                <Alert tone="success" title={t('users.forgot_sent_title')}>
                    {t('users.forgot_sent_text')}
                </Alert>
            ) : (
                <Form
                    onSubmit={() => {
                        post(sendUrl);
                    }}
                >
                    <p>{t('users.forgot_text')}</p>
                    <TextField
                        label={t('users.identifier')}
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
                    <Button type="submit" variant="primary" size="lg" busyLabel={processing && t('users.sending')}>
                        {t('users.send_link')}
                    </Button>
                </Form>
            )}
        </AuthPage>
    );
}

ForgottenPassword.layout = focusLayout;
