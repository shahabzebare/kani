import { router, useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Button, Card, Checkbox, Form, Row, Select, Stack, TextField } from '@/ui';

import { useNotificationsT } from './useNotificationsT';

export interface TimingValues {
    readonly dailySummary: boolean;
    readonly summaryHour: number;
    readonly quietHours: boolean;
    /** "23:00", in the person's own time zone. */
    readonly quietFrom: string;
    readonly quietTo: string;
}

const hours = Array.from({ length: 24 }, (_, hour) => hour);
const pauses = [1, 3, 7] as const;

export function Timing({ values, url }: { readonly values: TimingValues; readonly url: string }): ReactNode {
    const t = useNotificationsT();
    const { data, setData, put, processing, errors } = useForm({ ...values });

    return (
        <Card title={t('notifications.timing.title')}>
            <Form
                onSubmit={() => {
                    put(url, { preserveScroll: true });
                }}
            >
                <Checkbox
                    label={t('notifications.timing.summary')}
                    hint={t('notifications.timing.summary_hint')}
                    checked={data.dailySummary}
                    onChange={(event) => {
                        setData('dailySummary', event.target.checked);
                    }}
                />
                {data.dailySummary ? (
                    <Select
                        label={t('notifications.timing.hour')}
                        value={String(data.summaryHour)}
                        options={hours.map((hour) => ({ value: String(hour), label: `${String(hour).padStart(2, '0')}:00` }))}
                        error={errors.summaryHour}
                        onChange={(event) => {
                            setData('summaryHour', Number(event.target.value));
                        }}
                    />
                ) : null}
                <Checkbox
                    label={t('notifications.timing.quiet')}
                    hint={t('notifications.timing.quiet_hint')}
                    checked={data.quietHours}
                    onChange={(event) => {
                        setData('quietHours', event.target.checked);
                    }}
                />
                {data.quietHours ? (
                    <Row fields>
                        <TextField
                            type="time"
                            label={t('notifications.timing.from')}
                            value={data.quietFrom}
                            error={errors.quietFrom}
                            onChange={(event) => {
                                setData('quietFrom', event.target.value);
                            }}
                        />
                        <TextField
                            type="time"
                            label={t('notifications.timing.to')}
                            value={data.quietTo}
                            error={data.quietFrom === data.quietTo ? t('notifications.timing.same') : errors.quietTo}
                            onChange={(event) => {
                                setData('quietTo', event.target.value);
                            }}
                        />
                    </Row>
                ) : null}
                <Row>
                    <Button type="submit" variant="primary" disabled={processing}>
                        {t('notifications.save')}
                    </Button>
                </Row>
            </Form>
        </Card>
    );
}

export function Pause({ until, url }: { readonly until: string | null; readonly url: string }): ReactNode {
    const t = useNotificationsT();
    const { deadline } = useFormat();
    const pause = (days: number | null): void => {
        router.put(url, { days }, { preserveScroll: true });
    };

    return (
        <Card title={t('notifications.pause.title')}>
            <Stack gap={3}>
                <p>{until === null ? t('notifications.pause.hint') : t('notifications.pause.until', { date: deadline(until) })}</p>
                <Row>
                    {until === null ? (
                        pauses.map((days) => (
                            <Button
                                key={days}
                                onClick={() => {
                                    pause(days);
                                }}
                            >
                                {t(`notifications.pause.${days}`)}
                            </Button>
                        ))
                    ) : (
                        <Button
                            onClick={() => {
                                pause(null);
                            }}
                        >
                            {t('notifications.pause.end')}
                        </Button>
                    )}
                </Row>
            </Stack>
        </Card>
    );
}
