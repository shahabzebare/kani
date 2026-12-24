import { Head, router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Button, Card, DataTable, PageHeader, Row, Stack, Switch } from '@/ui';

import { Devices, type Device } from '../components/Devices';
import { Pause, Timing, type TimingValues } from '../components/Timing';
import { channels, type Category, type Channel } from '../components/types';
import { useNotificationsT } from '../components/useNotificationsT';
import { WhatsApp } from '../components/WhatsApp';

interface Choice {
    readonly isOn: boolean;
    /** The university always sends it. */
    readonly isLocked: boolean;
}

interface TypeRow {
    readonly key: string;
    readonly name: string;
    /** Without those that the university doesn't offer. */
    readonly channels: Partial<Record<Channel, Choice>>;
}

interface CategoryRows {
    readonly key: Category;
    readonly types: readonly TypeRow[];
}

interface SettingsProps {
    readonly categories: readonly CategoryRows[];
    readonly email: string | null;
    readonly timing: TimingValues;
    readonly pausedUntil: string | null;
    /** Null when the university has not set push up. */
    readonly pushKey: string | null;
    readonly devices: readonly Device[];
    /** Null when the university has no WhatsApp. */
    readonly whatsApp: { readonly phone: string | null } | null;
    readonly mutedCourses: readonly { readonly title: string; readonly url: string }[];
    readonly urls: {
        readonly preferences: string;
        readonly timing: string;
        readonly pause: string;
        readonly devices: string;
        readonly whatsApp: string;
    };
}

function withChoice(categories: SettingsProps['categories'], type: string, channel: Channel, isOn: boolean): SettingsProps['categories'] {
    return categories.map((category) => ({
        ...category,
        types: category.types.map((row) => (row.key === type ? { ...row, channels: { ...row.channels, [channel]: { isOn, isLocked: false } } } : row)),
    }));
}

export default function Settings(props: SettingsProps): ReactNode {
    const { categories, email, timing, pausedUntil, pushKey, devices, whatsApp, mutedCourses, urls } = props;
    const t = useNotificationsT();
    const offered = channels.filter((channel) => categories.some((category) => category.types.some((type) => type.channels[channel] !== undefined)));

    const choose = (type: string, channel: Channel, enabled: boolean): void => {
        router
            .optimistic<SettingsProps>((current) => ({ categories: withChoice(current.categories, type, channel, enabled) }))
            .put(urls.preferences, { types: [type], channel, enabled }, { preserveScroll: true });
    };

    return (
        <Stack>
            <Head title={t('notifications.settings.title')} />
            <PageHeader
                title={t('notifications.settings.title')}
                meta={email === null ? t('notifications.settings.no_email') : t('notifications.settings.email_to', { email: `\u2066${email}\u2069` })}
            />
            {pushKey === null ? null : <Devices pushKey={pushKey} devices={devices} url={urls.devices} />}
            {whatsApp === null ? null : <WhatsApp phone={whatsApp.phone} url={urls.whatsApp} />}
            <p>{t('notifications.settings.intro')}</p>
            {categories.map((category) => (
                <DataTable
                    key={category.key}
                    cards
                    caption={t(`notifications.category.${category.key}`)}
                    rows={category.types}
                    rowKey={(type) => type.key}
                    columns={[
                        { key: 'name', header: t('notifications.settings.what'), cell: (type) => type.name },
                        ...offered.map((channel) => ({
                            key: channel,
                            header: t(`notifications.channel.${channel}`),
                            cell: (type: TypeRow) => (
                                <ChannelCell
                                    name={type.name}
                                    channel={channel}
                                    choice={type.channels[channel]}
                                    onChange={(enabled) => {
                                        choose(type.key, channel, enabled);
                                    }}
                                />
                            ),
                        })),
                    ]}
                />
            ))}
            <Timing values={timing} url={urls.timing} />
            <Pause until={pausedUntil} url={urls.pause} />
            {mutedCourses.length === 0 ? null : <MutedCourses courses={mutedCourses} />}
        </Stack>
    );
}

interface ChannelCellProps {
    readonly name: string;
    readonly channel: Channel;
    readonly choice: Choice | undefined;
    readonly onChange: (enabled: boolean) => void;
}

function ChannelCell({ name, channel, choice, onChange }: ChannelCellProps): ReactNode {
    const t = useNotificationsT();

    if (choice === undefined) {
        return '—';
    }

    if (choice.isLocked) {
        return <span title={t('notifications.settings.required')}>{t('notifications.settings.always')}</span>;
    }

    return (
        <Switch
            label=""
            aria-label={t('notifications.settings.switch', { type: name, channel: t(`notifications.channel.${channel}`) })}
            checked={choice.isOn}
            onChange={(event) => {
                onChange(event.target.checked);
            }}
        />
    );
}

function MutedCourses({ courses }: { readonly courses: SettingsProps['mutedCourses'] }): ReactNode {
    const t = useNotificationsT();

    return (
        <Card title={t('notifications.muted.title')}>
            <Stack gap={3}>
                <p>{t('notifications.muted.hint')}</p>
                {courses.map((course) => (
                    <Row key={course.url} between>
                        <bdi>{course.title}</bdi>
                        <Button
                            size="sm"
                            aria-label={t('notifications.muted.end_on', { course: course.title })}
                            onClick={() => {
                                router.delete(course.url, { preserveScroll: true });
                            }}
                        >
                            {t('notifications.muted.end')}
                        </Button>
                    </Row>
                ))}
            </Stack>
        </Card>
    );
}
