import { router } from '@inertiajs/react';
import { useEffect, useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Button, Card, DataTable, Row, Stack, useToast } from '@/ui';

import { readPushState, turnOffPush, turnOnPush, type PushState } from '../lib/push';
import { useNotificationsT } from './useNotificationsT';

export interface Device {
    readonly id: number;
    readonly label: string;
    readonly endpoint: string;
    readonly addedAt: string;
}

interface DevicesProps {
    /** The university's public key for push messages. */
    readonly pushKey: string;
    readonly devices: readonly Device[];
    readonly url: string;
}

/** Push messages on the device in the person's hand, and the list of the others. */
export function Devices({ pushKey, devices, url }: DevicesProps): ReactNode {
    const t = useNotificationsT();

    return (
        <Stack gap={3}>
            <Card title={t('notifications.device.title')}>
                <ThisDevice pushKey={pushKey} devices={devices} url={url} />
            </Card>
            {devices.length === 0 ? null : <DeviceList devices={devices} url={url} />}
        </Stack>
    );
}

function ThisDevice({ pushKey, devices, url }: DevicesProps): ReactNode {
    const t = useNotificationsT();
    const toast = useToast();
    const [state, setState] = useState<PushState | null>(null);
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        let isShown = true;

        void readPushState(devices.map((device) => device.endpoint)).then((found) => {
            if (isShown) {
                setState(found);
            }
        });

        return () => {
            isShown = false;
        };
    }, [devices]);

    const turnOn = async (): Promise<void> => {
        setBusy(true);

        try {
            const address = await turnOnPush(pushKey);

            if (address === null) {
                setState(Notification.permission === 'denied' ? 'blocked' : 'off');
            } else {
                router.post(url, { ...address }, { preserveScroll: true });
            }
        } catch {
            toast({ text: t('notifications.device.failed'), icon: 'warning' });
        }

        setBusy(false);
    };

    switch (state) {
        case null:
            return null;
        case 'unsupported':
            return <Alert title={t('notifications.device.unsupported')} />;
        case 'needs_home_screen':
            return <p>{t('notifications.device.iphone')}</p>;
        case 'blocked':
            return <Alert tone="warning" title={t('notifications.device.blocked')} />;
        case 'on':
            return <Alert tone="success" title={t('notifications.device.is_on')} />;
        case 'off':
            return (
                <Stack gap={3}>
                    <p>{t('notifications.device.hint')}</p>
                    <Row>
                        <Button
                            variant="primary"
                            icon="bell"
                            disabled={busy}
                            onClick={() => {
                                void turnOn();
                            }}
                        >
                            {t('notifications.device.turn_on')}
                        </Button>
                    </Row>
                </Stack>
            );
    }
}

function DeviceList({ devices, url }: Pick<DevicesProps, 'devices' | 'url'>): ReactNode {
    const t = useNotificationsT();
    const { date } = useFormat();
    const name = (device: Device): string => (device.label === '' ? t('notifications.device.unknown') : device.label);

    const remove = async (device: Device): Promise<void> => {
        await turnOffPush(device.endpoint);
        router.delete(`${url}/${device.id}`, { preserveScroll: true });
    };

    return (
        <DataTable
            cards
            caption={t('notifications.device.list')}
            rows={devices}
            rowKey={(device) => device.id}
            columns={[
                { key: 'name', header: t('notifications.device.list'), cell: (device) => <bdi>{name(device)}</bdi> },
                { key: 'added', header: '', cell: (device) => t('notifications.device.added', { date: date(device.addedAt) }) },
                {
                    key: 'actions',
                    header: '',
                    cell: (device) => (
                        <Row>
                            <Button
                                size="sm"
                                aria-label={t('notifications.device.test_on', { device: name(device) })}
                                onClick={() => {
                                    router.post(`${url}/${device.id}/test`, {}, { preserveScroll: true });
                                }}
                            >
                                {t('notifications.device.test')}
                            </Button>
                            <Button
                                size="sm"
                                aria-label={t('notifications.device.remove_on', { device: name(device) })}
                                onClick={() => {
                                    void remove(device);
                                }}
                            >
                                {t('notifications.device.remove')}
                            </Button>
                        </Row>
                    ),
                },
            ]}
        />
    );
}
