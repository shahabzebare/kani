import { Head, usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Badge, Breadcrumbs, Button, ButtonLink, Card, Code, Details, PageHeader, Row, Stack } from '@/ui';

import { AccountActions } from '../../components/AccountActions';
import { AccountStatusBadge } from '../../components/AccountStatusBadge';
import { GiveRoleDialog } from '../../components/GiveRoleDialog';
import { RoleList } from '../../components/RoleList';
import { TemporaryPasswordDialog } from '../../components/TemporaryPasswordDialog';
import type { AccountAction, AccountRow, HeldRole, StaffRole, Unit } from '../../components/types';
import { useUsersT } from '../../components/useUsersT';

type AccountDetails = Omit<AccountRow, 'roles'> & {
    readonly studentNumber: string | null;
    readonly staffNumber: string | null;
    readonly phone: string | null;
    readonly isEmailConfirmed: boolean;
    readonly statusReason: string | null;
    readonly statusChangedAt: string | null;
    readonly lockedUntil: string | null;
    readonly temporaryPasswordExpiresAt: string | null;
    readonly createdAt: string;
    readonly roles: readonly HeldRole[];
};

interface AccountProps {
    readonly account: AccountDetails;
    readonly actions: readonly AccountAction[];
    readonly assignableRoles: readonly StaffRole[];
    readonly assignableUnits: readonly Unit[];
    readonly accessUrl: string | null;
    readonly indexUrl: string;
    readonly signInUrl: string;
}

export default function Account({ account, actions, assignableRoles, assignableUnits, accessUrl, indexUrl, signInUrl }: AccountProps): ReactNode {
    const t = useUsersT();
    const { deadline, date } = useFormat();
    const { errors } = usePage().props;
    const [isGiving, setIsGiving] = useState(false);
    const isOpen = account.status === 'active' || account.status === 'pending';
    const code = (value: string | null): ReactNode => (value === null ? t('users.none') : <Code>{value}</Code>);
    // The role form shows its own errors.
    const problems = isGiving ? [] : Object.values(errors);

    return (
        <Stack>
            <Head title={account.name} />
            <Breadcrumbs trail={[{ label: t('users.users'), href: indexUrl }]} current={account.name} />
            <PageHeader
                title={account.name}
                meta={<AccountStatusBadge status={account.status} />}
                actions={<AccountActions url={account.url} name={account.name} username={account.username} actions={actions} />}
            />
            {problems.map((problem) => (
                <Alert key={problem} tone="danger" title={problem} />
            ))}
            {account.lockedUntil === null ? null : (
                <Alert tone="warning" title={t('users.locked_until', { time: deadline(account.lockedUntil) })}>
                    {t('users.locked_text')}
                </Alert>
            )}
            {account.status === 'suspended' && account.statusChangedAt !== null ? (
                <Alert tone="danger" title={t('users.suspended_since', { time: deadline(account.statusChangedAt) })}>
                    {account.statusReason}
                </Alert>
            ) : null}
            {account.temporaryPasswordExpiresAt === null ? null : (
                <Alert title={t('users.temporary_until', { time: deadline(account.temporaryPasswordExpiresAt) })} />
            )}
            <Card title={t('users.details')}>
                <Details
                    items={[
                        { key: 'username', label: t('users.username'), value: code(account.username) },
                        { key: 'student', label: t('users.student_number'), value: code(account.studentNumber) },
                        { key: 'staff', label: t('users.staff_number'), value: code(account.staffNumber) },
                        { key: 'unit', label: t('users.home_unit'), value: account.unit ?? t('users.none') },
                        {
                            key: 'email',
                            label: t('users.email'),
                            value:
                                account.email === null ? (
                                    t('users.none')
                                ) : (
                                    <Row gap={2}>
                                        <Code>{account.email}</Code>
                                        {account.isEmailConfirmed ? null : <Badge tone="warning">{t('users.not_confirmed')}</Badge>}
                                    </Row>
                                ),
                        },
                        { key: 'phone', label: t('users.phone'), value: code(account.phone) },
                        { key: 'source', label: t('users.source'), value: t(`users.source.${account.source}`) },
                        { key: 'created', label: t('users.created'), value: date(account.createdAt) },
                        { key: 'seen', label: t('users.last_seen'), value: account.lastSeenAt === null ? t('users.never') : deadline(account.lastSeenAt) },
                    ]}
                />
            </Card>
            <Card
                title={t('users.staff_roles')}
                action={
                    <Row gap={2}>
                        {accessUrl === null ? null : (
                            <ButtonLink size="sm" variant="ghost" href={accessUrl}>
                                {t('users.check_access')}
                            </ButtonLink>
                        )}
                        {isOpen && assignableRoles.length > 0 ? (
                            <Button
                                size="sm"
                                icon="plus"
                                onClick={() => {
                                    setIsGiving(true);
                                }}
                            >
                                {t('users.give_role')}
                            </Button>
                        ) : null}
                    </Row>
                }
            >
                <RoleList roles={account.roles} name={account.name} />
            </Card>
            {isGiving ? (
                <GiveRoleDialog
                    url={`${account.url}/roles`}
                    roles={assignableRoles}
                    units={assignableUnits}
                    onClose={() => {
                        setIsGiving(false);
                    }}
                />
            ) : null}
            <TemporaryPasswordDialog name={account.name} username={account.username} signInUrl={signInUrl} />
        </Stack>
    );
}
