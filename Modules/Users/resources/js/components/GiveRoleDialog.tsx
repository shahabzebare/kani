import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Button, ChoiceGroup, Dialog, Form, Radio, Select } from '@/ui';

import type { StaffRole, Unit } from './types';
import { unitId, unitOptions } from './units';
import { useUsersT } from './useUsersT';

interface GiveRoleDialogProps {
    readonly url: string;
    readonly roles: readonly StaffRole[];
    readonly units: readonly Unit[];
    readonly onClose: () => void;
}

export function GiveRoleDialog({ url, roles, units, onClose }: GiveRoleDialogProps): ReactNode {
    const t = useUsersT();
    const { data, setData, transform, post, processing, errors } = useForm<{ role: StaffRole | null; orgUnitId: number | null }>({
        role: roles.length === 1 ? (roles[0] ?? null) : null,
        orgUnitId: null,
    });
    const needsUnit = data.role === 'org_manager' || data.role === 'org_viewer';
    const give = (): void => {
        transform((form) => ({ ...form, orgUnitId: needsUnit ? form.orgUnitId : null }));
        post(url, { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={t('users.give_role')}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button
                        variant="primary"
                        disabled={data.role === null || (needsUnit && data.orgUnitId === null)}
                        busyLabel={processing && t('users.saving')}
                        onClick={give}
                    >
                        {t('users.give_role')}
                    </Button>
                </>
            }
        >
            <Form onSubmit={give}>
                <ChoiceGroup legend={t('users.role')}>
                    {roles.map((role) => (
                        <Radio
                            key={role}
                            name="role"
                            label={t(`users.role.${role}`)}
                            hint={t(`users.role_hint.${role}`)}
                            checked={data.role === role}
                            onChange={() => {
                                setData('role', role);
                            }}
                        />
                    ))}
                    {errors.role === undefined ? null : <p role="alert">{errors.role}</p>}
                </ChoiceGroup>
                {needsUnit ? (
                    <Select
                        label={t('users.unit')}
                        wide
                        value={String(data.orgUnitId ?? '')}
                        error={errors.orgUnitId}
                        options={[{ value: '', label: t('users.choose_unit'), disabled: true }, ...unitOptions(units)]}
                        onChange={(event) => {
                            setData('orgUnitId', unitId(event.target.value));
                        }}
                    />
                ) : null}
            </Form>
        </Dialog>
    );
}
