import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Alert, Button, Code, Details, Dialog, Stack } from '@/ui';

import { useUsersT } from './useUsersT';

interface TemporaryPasswordDialogProps {
    readonly name: string;
    readonly username: string;
    readonly signInUrl: string;
}

/** Shows the password that came with this page once. Printing prints only the slip. */
export function TemporaryPasswordDialog({ name, username, signInUrl }: TemporaryPasswordDialogProps): ReactNode {
    const t = useUsersT();
    const { flash, props } = usePage();
    const [closed, setClosed] = useState<string | null>(null);
    const password = flash.temporaryPassword;

    if (password === undefined || password === closed) {
        return null;
    }

    const close = (): void => {
        setClosed(password);
    };

    return (
        <Dialog
            open
            onClose={close}
            title={t('users.temporary_password')}
            actions={
                <>
                    <Button
                        onClick={() => {
                            print();
                        }}
                    >
                        {t('users.print_slip')}
                    </Button>
                    <Button variant="primary" onClick={close}>
                        {t('ui.close')}
                    </Button>
                </>
            }
        >
            <Stack gap={4}>
                <Alert tone="warning" title={t('users.temporary_once')} />
                <div className="k-print">
                    <Stack gap={3}>
                        <p>{props.university.name}</p>
                        <Details
                            items={[
                                { key: 'name', label: t('users.name'), value: name },
                                { key: 'username', label: t('users.username'), value: <Code>{username}</Code> },
                                { key: 'password', label: t('users.password'), value: <Code>{password}</Code> },
                                { key: 'address', label: t('users.slip_address'), value: <Code>{signInUrl}</Code> },
                            ]}
                        />
                        <p>{t('users.slip_change')}</p>
                    </Stack>
                </div>
            </Stack>
        </Dialog>
    );
}
