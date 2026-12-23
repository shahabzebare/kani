import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Alert, AppLink, DataTable, EmptyState, Icon, PageHeader, Pagination, Stack } from '@/ui';

import type en from '../../../../lang/en.json';
import { RemoveRole } from '../../components/RoleList';
import type { HeldRole, StaffRole } from '../../components/types';
import { useUsersT } from '../../components/useUsersT';

export type AbilityName = keyof typeof en extends infer Key ? (Key extends `users.ability.${infer Name}` ? Name : never) : never;

interface RolesProps {
    readonly holders: readonly HeldRole[];
    readonly total: number;
    readonly perPage: number;
    readonly page: number;
    readonly roles: readonly StaffRole[];
    readonly abilities: readonly { readonly ability: AbilityName; readonly roles: readonly StaffRole[] }[];
}

export default function Roles({ holders, total, perPage, page, roles, abilities }: RolesProps): ReactNode {
    const t = useUsersT();
    const { errors } = usePage().props;

    return (
        <Stack>
            <Head title={t('users.roles_title')} />
            <PageHeader title={t('users.roles_title')} meta={t('users.roles_text')} />
            {Object.values(errors).map((problem) => (
                <Alert key={problem} tone="danger" title={problem} />
            ))}
            {holders.length === 0 ? (
                <EmptyState title={t('users.no_holders')}>{t('users.roles_text')}</EmptyState>
            ) : (
                <>
                    <DataTable
                        cards
                        caption={t('users.people_with_roles')}
                        rows={holders}
                        rowKey={(held) => held.id}
                        columns={[
                            { key: 'person', header: t('users.person'), cell: (held) => <AppLink href={held.personUrl ?? ''}>{held.personName}</AppLink> },
                            { key: 'role', header: t('users.role'), cell: (held) => t(`users.role.${held.role}`) },
                            { key: 'unit', header: t('users.unit'), cell: (held) => held.unit ?? t('users.whole_university') },
                            { key: 'remove', header: '', cell: (held) => <RemoveRole held={held} name={held.personName ?? ''} /> },
                        ]}
                    />
                    <Pagination page={page} perPage={perPage} total={total} hrefFor={(next) => `/admin/roles?page=${next}`} />
                </>
            )}
            <DataTable
                caption={t('users.what_roles_allow')}
                rows={abilities}
                rowKey={(row) => row.ability}
                columns={[
                    { key: 'ability', header: t('users.ability'), cell: (row) => t(`users.ability.${row.ability}`) },
                    ...roles.map((role) => ({
                        key: role,
                        header: t(`users.role.${role}`),
                        cell: (row: RolesProps['abilities'][number]) => <Mark isYes={row.roles.includes(role)} />,
                    })),
                ]}
            />
        </Stack>
    );
}

function Mark({ isYes }: { readonly isYes: boolean }): ReactNode {
    const t = useUsersT();

    return (
        <>
            {isYes ? <Icon name="check" size="sm" /> : <span aria-hidden="true">–</span>}
            <span className="k-visually-hidden">{t(isYes ? 'users.yes' : 'users.no')}</span>
        </>
    );
}
