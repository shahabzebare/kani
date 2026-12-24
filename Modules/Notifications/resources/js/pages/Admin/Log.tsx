import { Head, router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Badge, Breadcrumbs, Button, ButtonLink, Code, DataTable, EmptyState, Form, Menu, PageHeader, Row, Select, Stack, TextField, type BadgeTone } from '@/ui';

import { channels, type Channel } from '../../components/types';
import { useNotificationsT } from '../../components/useNotificationsT';

const tones = {
    pending: 'neutral',
    deferred: 'neutral',
    digest: 'neutral',
    sending: 'info',
    sent: 'success',
    delivered: 'success',
    read: 'success',
    failed: 'danger',
    skipped: 'warning',
} as const satisfies Record<string, BadgeTone>;

type Status = keyof typeof tones;

/** "deferred" reads the same as "pending", so one choice is enough. */
const statuses = ['pending', 'digest', 'sent', 'delivered', 'read', 'failed', 'skipped'] as const satisfies readonly Status[];

interface Delivery {
    readonly id: number;
    readonly person: string;
    readonly username: string;
    readonly about: string;
    readonly channel: Channel;
    readonly status: Status;
    readonly reason: string | null;
    readonly createdAt: string;
    readonly sentAt: string | null;
    readonly readAt: string | null;
}

interface LogProps {
    readonly rows: readonly Delivery[];
    readonly next: number | null;
    readonly filter: { readonly search: string | null; readonly channel: Channel | null; readonly status: Status | null; readonly before: number | null };
    readonly logUrl: string;
    readonly rulesUrl: string;
}

export default function Log({ rows, next, filter, logUrl, rulesUrl }: LogProps): ReactNode {
    const t = useNotificationsT();
    const { deadline } = useFormat();
    const [search, setSearch] = useState(filter.search ?? '');

    const address = (changes: Readonly<Record<string, string>>): string => {
        const wanted = { search, channel: filter.channel ?? '', status: filter.status ?? '', ...changes };
        const query = new URLSearchParams(Object.entries(wanted).filter(([, value]) => value !== '')).toString();

        return query === '' ? logUrl : `${logUrl}?${query}`;
    };

    return (
        <Stack>
            <Head title={t('notifications.log.title')} />
            <Breadcrumbs trail={[{ label: t('notifications.rules.title'), href: rulesUrl }]} current={t('notifications.log.title')} />
            <PageHeader
                title={t('notifications.log.title')}
                meta={t('notifications.log.intro')}
                actions={
                    <Menu
                        label={t('notifications.log.retry')}
                        trigger={(props) => (
                            <Button {...props} icon="upload">
                                {t('notifications.log.retry')}
                            </Button>
                        )}
                        items={channels.map((channel) => ({
                            key: channel,
                            label: t(`notifications.channel.${channel}`),
                            onSelect: () => {
                                router.post(`${logUrl}/${channel}/retry`, {}, { preserveScroll: true });
                            },
                        }))}
                    />
                }
            />
            <Form
                onSubmit={() => {
                    router.visit(address({}));
                }}
            >
                <Row fields>
                    <TextField
                        type="search"
                        label={t('notifications.log.search')}
                        value={search}
                        onChange={(event) => {
                            setSearch(event.target.value);
                        }}
                    />
                    <Select
                        label={t('notifications.log.channel')}
                        value={filter.channel ?? ''}
                        options={[{ value: '', label: t('notifications.log.any') }, ...channels.map((channel) => ({ value: channel, label: t(`notifications.channel.${channel}`) }))]}
                        onChange={(event) => {
                            router.visit(address({ channel: event.target.value }));
                        }}
                    />
                    <Select
                        label={t('notifications.log.status')}
                        value={filter.status ?? ''}
                        options={[{ value: '', label: t('notifications.log.any') }, ...statuses.map((status) => ({ value: status, label: t(`notifications.status.${status}`) }))]}
                        onChange={(event) => {
                            router.visit(address({ status: event.target.value }));
                        }}
                    />
                    <Button type="submit" icon="search">
                        {t('notifications.log.find')}
                    </Button>
                </Row>
            </Form>
            {rows.length === 0 ? (
                <EmptyState title={t('notifications.log.empty')}>{t('notifications.log.empty_hint')}</EmptyState>
            ) : (
                <DataTable
                    cards
                    caption={t('notifications.log.title')}
                    rows={rows}
                    rowKey={(row) => row.id}
                    columns={[
                        {
                            key: 'person',
                            header: t('notifications.log.person'),
                            cell: (row) => (
                                <Row gap={2}>
                                    <bdi>{row.person}</bdi>
                                    <Code>{row.username}</Code>
                                </Row>
                            ),
                        },
                        { key: 'about', header: t('notifications.settings.what'), cell: (row) => row.about },
                        { key: 'channel', header: t('notifications.log.channel'), cell: (row) => t(`notifications.channel.${row.channel}`) },
                        {
                            key: 'status',
                            header: t('notifications.log.status'),
                            cell: (row) => (
                                <Stack gap={1}>
                                    <span>
                                        <Badge tone={tones[row.status]}>{t(`notifications.status.${row.status}`)}</Badge>
                                    </span>
                                    {row.reason === null ? null : <span>{row.reason}</span>}
                                </Stack>
                            ),
                        },
                        { key: 'time', header: t('notifications.log.time'), cell: (row) => deadline(row.readAt ?? row.sentAt ?? row.createdAt) },
                    ]}
                />
            )}
            <Row>
                {filter.before === null ? null : <ButtonLink href={address({})}>{t('notifications.newest')}</ButtonLink>}
                {next === null ? null : <ButtonLink href={address({ before: String(next) })}>{t('notifications.older')}</ButtonLink>}
            </Row>
        </Stack>
    );
}
