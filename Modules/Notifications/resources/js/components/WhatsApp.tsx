import { router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Button, ButtonAnchor, Card, Code, Row, Stack } from '@/ui';

import { useNotificationsT } from './useNotificationsT';

/** The person proves that the number is theirs by writing to the university first. */
export function WhatsApp({ phone, url }: { readonly phone: string | null; readonly url: string }): ReactNode {
    const t = useNotificationsT();
    const { whatsApp: code } = usePage().flash;

    return (
        <Card title={t('notifications.whatsapp.title')}>
            <Stack gap={3}>
                {phone === null ? <p>{t('notifications.whatsapp.hint')}</p> : <p>{t('notifications.whatsapp.is_on', { phone: `\u2066${phone}\u2069` })}</p>}
                {phone === null && code !== undefined ? (
                    <>
                        <p>{t('notifications.whatsapp.send')}</p>
                        <p>
                            <Code>{code.text}</Code>
                        </p>
                        <Row>
                            <ButtonAnchor variant="primary" icon="external" href={code.url} target="_blank" rel="noreferrer">
                                {t('notifications.whatsapp.open')}
                            </ButtonAnchor>
                            <Button
                                onClick={() => {
                                    router.reload();
                                }}
                            >
                                {t('notifications.whatsapp.sent')}
                            </Button>
                        </Row>
                    </>
                ) : (
                    <Row>
                        {phone === null ? (
                            <Button
                                icon="message"
                                onClick={() => {
                                    router.post(url, {}, { preserveScroll: true });
                                }}
                            >
                                {t('notifications.whatsapp.connect')}
                            </Button>
                        ) : (
                            <Button
                                onClick={() => {
                                    router.delete(url, { preserveScroll: true });
                                }}
                            >
                                {t('notifications.whatsapp.disconnect')}
                            </Button>
                        )}
                    </Row>
                )}
            </Stack>
        </Card>
    );
}
