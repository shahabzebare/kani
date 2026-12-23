import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Badge, Button, ConfirmDialog, Row, Stack } from '@/ui';

import type { HeldRole } from './types';
import { useUsersT } from './useUsersT';

/** The roles of one person, each with a button for those who may take it away. */
export function RoleList({ roles, name }: { readonly roles: readonly HeldRole[]; readonly name: string }): ReactNode {
    const t = useUsersT();

    if (roles.length === 0) {
        return <p>{t('users.no_roles')}</p>;
    }

    return (
        <Stack gap={3}>
            {roles.map((held) => (
                <Row key={held.id} between>
                    <Row gap={2}>
                        <strong>{t(`users.role.${held.role}`)}</strong>
                        <span>{held.unit ?? t('users.whole_university')}</span>
                        {held.isFromSis ? <Badge>{t('users.source.sis')}</Badge> : null}
                        {held.assignedBy === null ? null : <small>{t('users.given_by', { name: held.assignedBy })}</small>}
                    </Row>
                    <RemoveRole held={held} name={name} />
                </Row>
            ))}
        </Stack>
    );
}

export function RemoveRole({ held, name }: { readonly held: HeldRole; readonly name: string }): ReactNode {
    const t = useUsersT();
    const [isAsking, setIsAsking] = useState(false);
    const { removeUrl } = held;
    const role = t(`users.role.${held.role}`);
    const close = (): void => {
        setIsAsking(false);
    };

    if (removeUrl === null) {
        return null;
    }

    return (
        <>
            <Button
                size="sm"
                aria-label={t('users.remove_role', { role, name })}
                onClick={() => {
                    setIsAsking(true);
                }}
            >
                {t('users.remove')}
            </Button>
            <ConfirmDialog
                open={isAsking}
                destructive
                title={t('users.remove_role', { role, name })}
                description={t('users.remove_role_text')}
                confirmLabel={t('users.remove')}
                onClose={close}
                onConfirm={() => {
                    router.delete(removeUrl, { preserveScroll: true, onFinish: close });
                }}
            />
        </>
    );
}
