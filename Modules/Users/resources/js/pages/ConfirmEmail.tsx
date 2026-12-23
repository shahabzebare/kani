import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { focusLayout } from '@/shell';
import { Alert, Button, ButtonLink, Form, Stack } from '@/ui';

import { AuthPage } from '../components/AuthPage';
import { useUsersT } from '../components/useUsersT';

interface ConfirmEmailProps {
    readonly email: string | null;
    /** Null when the link no longer works. */
    readonly confirmUrl: string | null;
    readonly homeUrl: string;
}

export default function ConfirmEmail({ email, confirmUrl, homeUrl }: ConfirmEmailProps): ReactNode {
    const t = useUsersT();
    const { post, processing } = useForm({});

    return (
        <AuthPage title={t('users.confirm_email_title')}>
            {confirmUrl === null ? (
                <Stack>
                    <Alert tone="warning" title={t('users.link_expired')}>
                        {t('users.link_expired_text')}
                    </Alert>
                    <ButtonLink href={homeUrl}>{t('users.go_home')}</ButtonLink>
                </Stack>
            ) : (
                <Form
                    onSubmit={() => {
                        post(confirmUrl);
                    }}
                >
                    <p>{t('users.confirm_email_text', { email: email ?? '' })}</p>
                    <Button type="submit" variant="primary" size="lg" busyLabel={processing && t('users.saving')}>
                        {t('users.confirm_email')}
                    </Button>
                </Form>
            )}
        </AuthPage>
    );
}

ConfirmEmail.layout = focusLayout;
