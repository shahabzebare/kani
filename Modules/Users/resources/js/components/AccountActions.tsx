import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Button, ConfirmDialog, Dialog, Menu, Row, Stack, TextArea, TextField, type MenuItem } from '@/ui';

import type { AccountAction } from './types';
import { useUsersT } from './useUsersT';

/** The actions that ask first. The address of each is the account's own plus this path. */
const steps = {
    temporary_password: { path: '/temporary-password', isDanger: false },
    password_link: { path: '/password-link', isDanger: false },
    suspend: { path: '/suspend', isDanger: true },
    archive: { path: '/archive', isDanger: true },
    anonymise: { path: '/anonymise', isDanger: true },
    delete: { path: '', isDanger: true },
    take_over: { path: '/take-over', isDanger: false },
} as const;

type Step = keyof typeof steps;

interface AccountActionsProps {
    readonly url: string;
    readonly name: string;
    readonly username: string;
    readonly actions: readonly AccountAction[];
}

export function AccountActions({ url, name, username, actions }: AccountActionsProps): ReactNode {
    const t = useUsersT();
    const [step, setStep] = useState<Step | null>(null);
    const can = (action: AccountAction): boolean => actions.includes(action);
    const now = (path: string): void => {
        router.post(url + path, {}, { preserveScroll: true });
    };
    const ask = (key: Step, icon?: 'key' | 'message'): MenuItem => ({
        key,
        label: t(`users.action.${key}`),
        danger: steps[key].isDanger,
        ...(icon === undefined ? {} : { icon }),
        onSelect: () => {
            setStep(key);
        },
    });

    const items: MenuItem[] = [
        ...(can('edit') ? [{ key: 'edit', label: t('users.action.edit'), href: `${url}/edit` }] : []),
        ...(can('reset_password') ? [ask('temporary_password', 'key'), ask('password_link', 'message')] : []),
        ...(can('unlock')
            ? [
                  {
                      key: 'unlock',
                      label: t('users.action.unlock'),
                      onSelect: () => {
                          now('/unlock');
                      },
                  },
              ]
            : []),
        ...(can('restore')
            ? [
                  {
                      key: 'restore',
                      label: t('users.action.restore'),
                      onSelect: () => {
                          now('/restore');
                      },
                  },
              ]
            : []),
        ...(can('take_over') ? [ask('take_over')] : []),
        ...(can('suspend') ? [ask('suspend')] : []),
        ...(can('archive') ? [ask('archive')] : []),
        ...(can('anonymise') ? [ask('anonymise')] : []),
        ...(can('delete') ? [ask('delete')] : []),
    ];

    if (items.length === 0) {
        return null;
    }

    return (
        <Row>
            <Menu
                label={t('users.actions')}
                items={items}
                trigger={(props) => (
                    <Button icon="more" {...props}>
                        {t('users.actions')}
                    </Button>
                )}
            />
            {step === null ? null : (
                <StepDialog
                    key={step}
                    step={step}
                    url={url}
                    name={name}
                    username={username}
                    onClose={() => {
                        setStep(null);
                    }}
                />
            )}
        </Row>
    );
}

interface StepDialogProps {
    readonly step: Step;
    readonly url: string;
    readonly name: string;
    readonly username: string;
    readonly onClose: () => void;
}

function StepDialog({ step, url, name, username, onClose }: StepDialogProps): ReactNode {
    const t = useUsersT();
    const [text, setText] = useState('');
    const [isBusy, setIsBusy] = useState(false);
    const { path, isDanger } = steps[step];
    const label = t(`users.action.${step}`);

    const run = (): void => {
        const options = {
            preserveScroll: true,
            onStart: () => {
                setIsBusy(true);
            },
            onFinish: onClose,
        };

        if (step === 'delete') {
            router.delete(url, options);
        } else {
            router.post(url + path, step === 'suspend' ? { reason: text.trim() } : {}, options);
        }
    };

    const common = { open: true, onClose, title: t(`users.ask.${step}`, { name }), description: t(`users.ask.${step}_text`) };

    if (step !== 'suspend' && step !== 'anonymise') {
        return <ConfirmDialog {...common} confirmLabel={label} destructive={isDanger} busyLabel={isBusy && t('users.saving')} onConfirm={run} />;
    }

    const isReady = step === 'suspend' ? text.trim() !== '' : text === username;

    return (
        <Dialog
            {...common}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button variant="danger" disabled={!isReady} busyLabel={isBusy && t('users.saving')} onClick={run}>
                        {label}
                    </Button>
                </>
            }
        >
            <Stack gap={3}>
                {step === 'suspend' ? (
                    <TextArea
                        label={t('users.reason')}
                        hint={t('users.reason_hint')}
                        wide
                        maxLength={500}
                        value={text}
                        onChange={(event) => {
                            setText(event.target.value);
                        }}
                    />
                ) : (
                    <TextField
                        label={t('users.ask.anonymise_type', { word: username })}
                        dir="ltr"
                        wide
                        autoComplete="off"
                        value={text}
                        onChange={(event) => {
                            setText(event.target.value);
                        }}
                    />
                )}
            </Stack>
        </Dialog>
    );
}
