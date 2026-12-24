import { Head, router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { cx } from '@/lib/cx';
import { AppLink, Badge, Button, ButtonLink, Card, EmptyState, FilterChips, Menu, PageHeader, Row, Stack } from '@/ui';

import type { Category } from '../components/types';
import { useNotificationsT } from '../components/useNotificationsT';

import '../components/inbox.css';

interface Note {
    readonly id: number;
    readonly title: string;
    readonly text: string;
    readonly excerpt: string | null;
    readonly category: Category | null;
    readonly priority: 'critical' | 'normal' | 'low';
    readonly createdAt: string;
    readonly isRead: boolean;
    /** Marks it as read and goes on to what it is about. */
    readonly url: string;
    readonly muteUrl: string | null;
    readonly isMuted: boolean;
}

interface InboxProps {
    readonly rows: readonly Note[];
    readonly filter: { readonly unread: boolean; readonly before: number | null };
    /** Where the older ones begin. Null on the last page. */
    readonly next: number | null;
    readonly indexUrl: string;
    readonly readUrl: string;
    readonly settingsUrl: string;
}

export default function Index({ rows, filter, next, indexUrl, readUrl, settingsUrl }: InboxProps): ReactNode {
    const t = useNotificationsT();
    const show = filter.unread ? 'unread' : 'all';
    const first = filter.unread ? `${indexUrl}?unread=1` : indexUrl;

    return (
        <Stack>
            <Head title={t('notifications.title')} />
            <PageHeader
                title={t('notifications.title')}
                actions={
                    <Row>
                        {rows.some((row) => !row.isRead) ? (
                            <Button
                                icon="check"
                                onClick={() => {
                                    router.put(readUrl, {}, { preserveScroll: true });
                                }}
                            >
                                {t('notifications.read_all')}
                            </Button>
                        ) : null}
                        <ButtonLink href={settingsUrl} icon="settings">
                            {t('notifications.settings.title')}
                        </ButtonLink>
                    </Row>
                }
            />
            <FilterChips
                label={t('notifications.filter')}
                value={show}
                options={[
                    { value: 'all', label: t('notifications.all') },
                    { value: 'unread', label: t('notifications.unread') },
                ]}
                onChange={(value) => {
                    router.visit(value === 'unread' ? `${indexUrl}?unread=1` : indexUrl);
                }}
            />
            {rows.length === 0 ? (
                <EmptyState title={t(filter.unread ? 'notifications.empty_unread' : 'notifications.empty')}>
                    {t(filter.unread ? 'notifications.empty_unread_hint' : 'notifications.empty_hint')}
                </EmptyState>
            ) : (
                <Card title={t(filter.unread ? 'notifications.unread' : 'notifications.all')} flush>
                    {rows.map((row) => (
                        <NoteRow key={row.id} note={row} />
                    ))}
                </Card>
            )}
            <Row>
                {filter.before === null ? null : <ButtonLink href={first}>{t('notifications.newest')}</ButtonLink>}
                {next === null ? null : <ButtonLink href={`${first}${filter.unread ? '&' : '?'}before=${next}`}>{t('notifications.older')}</ButtonLink>}
            </Row>
        </Stack>
    );
}

function NoteRow({ note }: { readonly note: Note }): ReactNode {
    const t = useNotificationsT();
    const { deadline } = useFormat();
    const { muteUrl } = note;

    return (
        <div className={cx('k-note', !note.isRead && 'k-note--unread')}>
            {/* Opening it marks it as read, so it must not be fetched ahead. */}
            <AppLink className="k-note__link" href={note.url} prefetch={false}>
                <span className="k-note__title">
                    <bdi>{note.title}</bdi>
                    {note.isRead ? null : <Badge tone="accent">{t('notifications.new')}</Badge>}
                </span>
                {note.text === '' ? null : <span>{note.text}</span>}
                {note.excerpt === null ? null : (
                    <span className="k-note__more" dir="auto">
                        {note.excerpt}
                    </span>
                )}
                <span className="k-note__more">{deadline(note.createdAt)}</span>
            </AppLink>
            {muteUrl === null ? null : (
                <Menu
                    label={t('notifications.actions', { title: note.title })}
                    items={[
                        note.isMuted
                            ? {
                                  key: 'unmute',
                                  icon: 'bell',
                                  label: t('notifications.unmute_course'),
                                  onSelect: () => {
                                      router.delete(muteUrl, { preserveScroll: true });
                                  },
                              }
                            : {
                                  key: 'mute',
                                  icon: 'bell',
                                  label: t('notifications.mute_course'),
                                  onSelect: () => {
                                      router.put(muteUrl, {}, { preserveScroll: true });
                                  },
                              },
                    ]}
                />
            )}
        </div>
    );
}
