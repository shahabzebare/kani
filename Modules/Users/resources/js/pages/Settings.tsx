import { Head, router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { localeInfo, locales, useFormat, useLocale } from '@/i18n';
import { useAppearance } from '@/shell';
import { Badge, Button, ButtonLink, Card, Code, DataTable, Grid, PageHeader, RadioCard, Row, Stack } from '@/ui';

import { useUsersT } from '../components/useUsersT';

interface Session {
    readonly hash: string;
    readonly browser: string | null;
    readonly system: string | null;
    readonly ip: string | null;
    readonly lastActivityAt: string;
    readonly isCurrent: boolean;
}

interface SettingsProps {
    readonly passwordUrl: string;
    readonly profileUrl: string;
    readonly sessionsUrl: string;
    readonly sessions: readonly Session[];
}

export default function Settings({ passwordUrl, profileUrl, sessionsUrl, sessions }: SettingsProps): ReactNode {
    const t = useUsersT();
    const { style, theme, change, changeLocale } = useAppearance();
    const { locale } = useLocale();

    return (
        <Stack>
            <Head title={t('users.settings')} />
            <PageHeader title={t('users.settings')} actions={<ButtonLink href={profileUrl}>{t('users.profile')}</ButtonLink>} />
            <Card title={t('users.style')}>
                <Grid>
                    {(['classic', 'modern'] as const).map((value) => (
                        <RadioCard
                            key={value}
                            name="style"
                            label={t(`users.style_${value}`)}
                            hint={t(`users.style_${value}_hint`)}
                            checked={style === value}
                            onChange={() => {
                                change({ style: value });
                            }}
                        />
                    ))}
                </Grid>
            </Card>
            <Card title={t('users.theme')}>
                <Grid min={180}>
                    {(['system', 'light', 'dark'] as const).map((value) => (
                        <RadioCard
                            key={value}
                            name="theme"
                            label={t(`users.theme_${value}`)}
                            checked={theme === value}
                            onChange={() => {
                                change({ theme: value });
                            }}
                        />
                    ))}
                </Grid>
            </Card>
            <Card title={t('users.language')}>
                <Grid min={180}>
                    {locales.map((value) => (
                        <RadioCard
                            key={value}
                            name="language"
                            label={<span lang={localeInfo[value].lang}>{localeInfo[value].name}</span>}
                            checked={locale === value}
                            onChange={() => {
                                changeLocale(value);
                            }}
                        />
                    ))}
                </Grid>
            </Card>
            <Card title={t('users.security')}>
                <ButtonLink href={passwordUrl}>{t('users.change_password')}</ButtonLink>
            </Card>
            <Sessions sessions={sessions} url={sessionsUrl} />
        </Stack>
    );
}

function Sessions({ sessions, url }: { readonly sessions: readonly Session[]; readonly url: string }): ReactNode {
    const t = useUsersT();
    const { deadline } = useFormat();
    const device = ({ browser, system }: Session): string => [browser, system].filter((part) => part !== null).join(' · ') || t('users.unknown_device');

    return (
        <Stack gap={3}>
            <DataTable
                cards
                caption={t('users.sessions')}
                rows={sessions}
                rowKey={(session) => session.hash}
                columns={[
                    {
                        key: 'device',
                        header: t('users.sessions'),
                        cell: (session) => (
                            <Row gap={2}>
                                <bdi>{device(session)}</bdi>
                                {session.isCurrent ? <Badge tone="success">{t('users.this_device')}</Badge> : null}
                            </Row>
                        ),
                    },
                    { key: 'ip', header: 'IP', cell: (session) => (session.ip === null ? '' : <Code>{session.ip}</Code>) },
                    { key: 'active', header: t('users.last_seen'), cell: (session) => deadline(session.lastActivityAt) },
                    {
                        key: 'end',
                        header: '',
                        cell: (session) =>
                            session.isCurrent ? null : (
                                <Button
                                    size="sm"
                                    aria-label={t('users.end_session_on', { device: device(session) })}
                                    onClick={() => {
                                        router.delete(`${url}/${session.hash}`, { preserveScroll: true });
                                    }}
                                >
                                    {t('users.end_session')}
                                </Button>
                            ),
                    },
                ]}
            />
            {sessions.length > 1 ? (
                <Row>
                    <Button
                        onClick={() => {
                            router.delete(url, { preserveScroll: true });
                        }}
                    >
                        {t('users.end_sessions')}
                    </Button>
                </Row>
            ) : null}
        </Stack>
    );
}
