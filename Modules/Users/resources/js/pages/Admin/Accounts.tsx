import { Head, router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { AppLink, Badge, Button, ButtonLink, Code, DataTable, EmptyState, FilterChips, Form, PageHeader, Pagination, Row, Select, Stack, TextField } from '@/ui';

import { AccountStatusBadge } from '../../components/AccountStatusBadge';
import type { AccountRow, Unit } from '../../components/types';
import { unitId, unitOptions } from '../../components/units';
import { useUsersT } from '../../components/useUsersT';

const filters = ['all', 'students', 'staff', 'pending', 'suspended', 'never_signed_in', 'archived'] as const;

interface List {
    readonly search: string | null;
    readonly filter: (typeof filters)[number];
    readonly unit: number | null;
    readonly page: number;
}

interface AccountsProps {
    readonly accounts: readonly AccountRow[];
    readonly total: number;
    readonly perPage: number;
    readonly list: List;
    readonly units: readonly Unit[];
    readonly createUrl: string | null;
    /** Only for people who may reset every password. */
    readonly activationsUrl: string | null;
}

/** The address of a list, without the parts that have their usual value. */
export function listUrl({ search, filter, unit, page }: List): string {
    const query = new URLSearchParams();

    if (search !== null && search !== '') {
        query.set('search', search);
    }

    if (filter !== 'all') {
        query.set('filter', filter);
    }

    if (unit !== null) {
        query.set('unit', String(unit));
    }

    if (page > 1) {
        query.set('page', String(page));
    }

    return query.size === 0 ? '/admin/users' : `/admin/users?${query.toString()}`;
}

export default function Accounts({ accounts, total, perPage, list, units, createUrl, activationsUrl }: AccountsProps): ReactNode {
    const t = useUsersT();
    const { deadline } = useFormat();
    const [search, setSearch] = useState(list.search ?? '');

    const show = (changes: Partial<List>): void => {
        router.visit(listUrl({ ...list, search, page: 1, ...changes }), { preserveState: true, preserveScroll: true });
    };

    return (
        <Stack>
            <Head title={t('users.users')} />
            <PageHeader
                title={t('users.users')}
                meta={t.plural('users.count', total)}
                actions={
                    <Row>
                        {activationsUrl === null ? null : <ButtonLink href={activationsUrl}>{t('users.activation.activate_many')}</ButtonLink>}
                        {createUrl === null ? null : (
                            <ButtonLink variant="primary" icon="plus" href={createUrl}>
                                {t('users.add_user')}
                            </ButtonLink>
                        )}
                    </Row>
                }
            />
            <Form
                onSubmit={() => {
                    show({});
                }}
            >
                <Row>
                    <TextField
                        label={t('users.search')}
                        type="search"
                        placeholder={t('users.search_hint')}
                        value={search}
                        onChange={(event) => {
                            setSearch(event.target.value);
                        }}
                    />
                    <Select
                        label={t('users.unit')}
                        value={String(list.unit ?? '')}
                        options={[{ value: '', label: t('users.all_units') }, ...unitOptions(units)]}
                        onChange={(event) => {
                            show({ unit: unitId(event.target.value) });
                        }}
                    />
                </Row>
                <Row>
                    <Button type="submit" icon="search">
                        {t('users.search')}
                    </Button>
                </Row>
            </Form>
            <FilterChips
                label={t('users.filter')}
                value={list.filter}
                options={filters.map((value) => ({ value, label: t(`users.filter.${value}`) }))}
                onChange={(filter) => {
                    show({ filter });
                }}
            />
            {accounts.length === 0 ? (
                <EmptyState title={t('users.no_users')}>{t('users.no_users_text')}</EmptyState>
            ) : (
                <>
                    <DataTable
                        cards
                        caption={t('users.users')}
                        rows={accounts}
                        rowKey={(account) => account.url}
                        columns={[
                            { key: 'name', header: t('users.name'), cell: (account) => <AppLink href={account.url}>{account.name}</AppLink> },
                            { key: 'username', header: t('users.username'), cell: (account) => <Code>{account.username}</Code> },
                            { key: 'number', header: t('users.number'), cell: (account) => (account.number === null ? null : <Code>{account.number}</Code>) },
                            { key: 'unit', header: t('users.unit'), cell: (account) => account.unit },
                            {
                                key: 'roles',
                                header: t('users.roles'),
                                cell: (account) =>
                                    account.roles.length === 0 ? null : (
                                        <Row gap={1}>
                                            {account.roles.map((role) => (
                                                <Badge key={role}>{t(`users.role.${role}`)}</Badge>
                                            ))}
                                        </Row>
                                    ),
                            },
                            { key: 'status', header: t('users.status'), cell: (account) => <AccountStatusBadge status={account.status} /> },
                            { key: 'source', header: t('users.source'), cell: (account) => t(`users.source.${account.source}`) },
                            {
                                key: 'seen',
                                header: t('users.last_seen'),
                                cell: (account) => (account.lastSeenAt === null ? t('users.never') : deadline(account.lastSeenAt)),
                            },
                        ]}
                    />
                    <Pagination page={list.page} perPage={perPage} total={total} hrefFor={(page) => listUrl({ ...list, page })} />
                </>
            )}
        </Stack>
    );
}
