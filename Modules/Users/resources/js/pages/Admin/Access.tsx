import { Head, router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Alert, Badge, Breadcrumbs, Card, PageHeader, Row, Select, Stack } from '@/ui';

import type { AccountStatus, StaffRole, Unit } from '../../components/types';
import { unitOptions } from '../../components/units';
import { useUsersT } from '../../components/useUsersT';
import type { AbilityName } from './Roles';

interface Reason {
    readonly role: StaffRole;
    readonly unit: string | null;
    readonly hasAbility: boolean;
    readonly coversUnit: boolean;
}

interface AccessProps {
    readonly name: string;
    readonly status: AccountStatus;
    readonly accountUrl: string;
    readonly question: { readonly ability: AbilityName; readonly unit: number | null };
    readonly isAllowed: boolean;
    readonly isParticipation: boolean;
    readonly reasons: readonly Reason[];
    readonly abilities: readonly AbilityName[];
    readonly units: readonly Unit[];
}

export default function Access({ name, status, accountUrl, question, isAllowed, isParticipation, reasons, abilities, units }: AccessProps): ReactNode {
    const t = useUsersT();
    const title = t('users.access_title', { name });
    const ask = (ability: string, unit: string): void => {
        const query = new URLSearchParams({ ability, ...(unit === '' ? {} : { unit }) });
        router.visit(`${accountUrl}/access?${query.toString()}`, { preserveState: true, preserveScroll: true });
    };
    const unit = String(question.unit ?? '');

    return (
        <Stack>
            <Head title={title} />
            <Breadcrumbs trail={[{ label: name, href: accountUrl }]} current={t('users.check_access')} />
            <PageHeader title={title} />
            <Row gap={4}>
                <Select
                    label={t('users.access_ability')}
                    value={question.ability}
                    options={abilities.map((value) => ({ value, label: t(`users.ability.${value}`) }))}
                    onChange={(event) => {
                        ask(event.target.value, unit);
                    }}
                />
                <Select
                    label={t('users.access_unit')}
                    value={unit}
                    options={[{ value: '', label: t('users.whole_university') }, ...unitOptions(units)]}
                    onChange={(event) => {
                        ask(question.ability, event.target.value);
                    }}
                />
            </Row>
            <Alert tone={isAllowed ? 'success' : 'warning'} title={t(isAllowed ? 'users.access_yes' : 'users.access_no')} />
            <Card title={t('users.access_why')}>
                <Stack gap={3}>
                    {status === 'active' ? null : <p>{t('users.access_not_active')}</p>}
                    {isParticipation ? <p>{t('users.access_course_only')}</p> : null}
                    {reasons.length === 0 ? <p>{t('users.access_no_roles')}</p> : null}
                    {reasons.map((reason) => (
                        <Row key={`${reason.role} ${reason.unit ?? ''}`} gap={2}>
                            <strong>{t(`users.role.${reason.role}`)}</strong>
                            <span>{reason.unit ?? t('users.whole_university')}</span>
                            <ReasonBadge reason={reason} />
                        </Row>
                    ))}
                </Stack>
            </Card>
        </Stack>
    );
}

function ReasonBadge({ reason }: { readonly reason: Reason }): ReactNode {
    const t = useUsersT();

    if (!reason.hasAbility) {
        return <Badge>{t('users.access_lacks')}</Badge>;
    }

    return reason.coversUnit ? <Badge tone="success">{t('users.access_grants')}</Badge> : <Badge tone="warning">{t('users.access_elsewhere')}</Badge>;
}
