import { router, useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Avatar, Badge, Button, ButtonLink, Code, ConfirmDialog, CourseFrame, DataTable, Dialog, EmptyState, FilterChips, Menu, Pagination, Row, Select, Stack, type Column, type CourseHeader } from '@/ui';

import { listUrl } from '../components/listUrl';
import { PeoplePicker, type Person } from '../components/PeoplePicker';
import { SearchForm } from '../components/SearchForm';
import type { Pages, Role } from '../components/types';
import { useCourseT } from '../components/words';

import '../components/item.css';

/** MemberRowData on the server. */
interface Member {
    readonly id: number;
    readonly name: string;
    readonly initials: string;
    readonly role: Role;
    readonly isSuspended: boolean;
    readonly username: string | null;
    readonly studentNumber: string | null;
    readonly lastAccessedAt: string | null;
    readonly canManage: boolean;
}

interface MembersProps {
    readonly course: CourseHeader;
    readonly members: readonly Member[];
    readonly pages: Pages;
    readonly filter: { readonly search: string | null; readonly role: Role | null };
    readonly counts: Readonly<Record<Role, number>>;
    readonly showsIdentity: boolean;
    /** The roles the reader may give. Empty for people who can't add anyone. */
    readonly roles: readonly Role[];
    /** Where staff make access slips for members with a new account. Null for everybody else. */
    readonly activationUrl: string | null;
}

type Open = { readonly kind: 'add' } | { readonly kind: 'role' | 'remove'; readonly member: Member };

const allRoles = ['student', 'teacher', 'assistant', 'viewer'] as const;

export default function Members({ course, members, pages, filter, counts, showsIdentity, roles, activationUrl }: MembersProps): ReactNode {
    const t = useCourseT();
    const { number, deadline } = useFormat();
    const [open, setOpen] = useState<Open | null>(null);
    const [problem, setProblem] = useState<string>();
    const path = `/courses/${course.id}/members`;

    const close = (): void => {
        setOpen(null);
    };
    const show = (changes: Partial<MembersProps['filter']>): void => {
        router.visit(listUrl(path, { ...filter, ...changes }), { preserveState: true, preserveScroll: true });
    };
    const options = {
        preserveScroll: true,
        onStart: () => {
            setProblem(undefined);
        },
        onError: ({ member }: Record<string, string>) => {
            setProblem(member);
        },
    };

    const name: Column<Member> = {
        key: 'name',
        header: t('courses.members.name'),
        cell: (member) => (
            <span className="k-person">
                <Avatar name={member.name} initials={member.initials} size="sm" teacher={member.role === 'teacher'} />
                {member.name}
                {member.isSuspended ? <Badge>{t('courses.members.suspended')}</Badge> : null}
            </span>
        ),
    };
    const role: Column<Member> = { key: 'role', header: t('courses.members.role'), cell: (member) => t(`courses.role.${member.role}`) };
    const identity: readonly Column<Member>[] = [
        {
            key: 'number',
            header: t('courses.members.number'),
            cell: ({ studentNumber, username }) => <Code>{studentNumber ?? username ?? ''}</Code>,
        },
        {
            key: 'seen',
            header: t('courses.members.seen'),
            cell: ({ lastAccessedAt }) => (lastAccessedAt === null ? t('courses.members.never') : deadline(lastAccessedAt)),
        },
    ];
    const actions: Column<Member> = {
        key: 'actions',
        header: '',
        cell: (member) =>
            member.canManage ? (
                <Menu
                    label={t('courses.section_actions', { name: member.name })}
                    items={[
                        {
                            key: 'role',
                            label: t('courses.members.change_role'),
                            icon: 'users',
                            onSelect: () => {
                                setOpen({ kind: 'role', member });
                            },
                        },
                        {
                            key: 'suspend',
                            label: t(member.isSuspended ? 'courses.members.reactivate' : 'courses.members.suspend'),
                            icon: member.isSuspended ? 'check' : 'lock',
                            onSelect: () => {
                                router.put(`/members/${member.id}`, { isSuspended: !member.isSuspended }, options);
                            },
                        },
                        {
                            key: 'remove',
                            label: t('courses.members.remove'),
                            icon: 'trash',
                            danger: true,
                            separated: true,
                            onSelect: () => {
                                setOpen({ kind: 'remove', member });
                            },
                        },
                    ]}
                />
            ) : null,
    };

    return (
        <CourseFrame
            course={course}
            tab="members"
            actions={
                <Row>
                    {activationUrl === null ? null : <ButtonLink href={activationUrl}>{t('courses.members.activate')}</ButtonLink>}
                    {roles.length === 0 ? null : (
                        <Button
                            variant="primary"
                            icon="plus"
                            onClick={() => {
                                setOpen({ kind: 'add' });
                            }}
                        >
                            {t('courses.members.add')}
                        </Button>
                    )}
                </Row>
            }
        >
            {problem === undefined ? null : <Alert tone="danger" title={problem} />}
            <SearchForm
                label={t('courses.members.search')}
                value={filter.search ?? ''}
                onSearch={(search) => {
                    show({ search });
                }}
            />
            <FilterChips
                label={t('courses.members.role')}
                value={filter.role ?? 'all'}
                options={[
                    { value: 'all', label: t('courses.role.all') },
                    ...allRoles.filter((key) => counts[key] > 0).map((key) => ({ value: key, label: `${t(`courses.role.${key}`)} · ${number(counts[key])}` })),
                ]}
                onChange={(value) => {
                    show({ role: value === 'all' ? null : value });
                }}
            />
            {members.length === 0 ? (
                <EmptyState title={t('courses.members.none')}>{t('courses.members.none_text')}</EmptyState>
            ) : (
                <>
                    <DataTable
                        cards
                        caption={t('courses.tab.members')}
                        rows={members}
                        rowKey={({ id }) => id}
                        columns={[name, role, ...(showsIdentity ? identity : []), ...(members.some(({ canManage }) => canManage) ? [actions] : [])]}
                    />
                    <Pagination {...pages} hrefFor={(page) => listUrl(path, { ...filter, page })} />
                </>
            )}
            {open?.kind === 'add' ? <AddMembersDialog path={path} roles={roles} onClose={close} /> : null}
            {open?.kind === 'role' ? <RoleDialog member={open.member} roles={roles} onClose={close} /> : null}
            {open?.kind === 'remove' ? (
                <ConfirmDialog
                    open
                    destructive
                    onClose={close}
                    title={t('courses.members.remove_title', { name: open.member.name })}
                    description={t('courses.members.remove_text')}
                    confirmLabel={t('courses.members.remove')}
                    onConfirm={() => {
                        close();
                        router.delete(`/members/${open.member.id}`, options);
                    }}
                />
            ) : null}
        </CourseFrame>
    );
}

interface AddMembersDialogProps {
    readonly path: string;
    readonly roles: MembersProps['roles'];
    readonly onClose: () => void;
}

function AddMembersDialog({ path, roles, onClose }: AddMembersDialogProps): ReactNode {
    const t = useCourseT();
    const [people, setPeople] = useState<readonly Person[]>([]);
    // Most people who join a course are students.
    const form = useForm<{ role: Role }>({ role: roles.includes('student') ? 'student' : (roles[0] ?? 'student') });

    return (
        <Dialog
            open
            onClose={onClose}
            title={t('courses.members.add')}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button
                        variant="primary"
                        disabled={people.length === 0}
                        busyLabel={form.processing && t('ui.saving')}
                        onClick={() => {
                            form.transform((data) => ({ ...data, userIds: people.map(({ id }) => id) }));
                            form.post(path, { preserveScroll: true, onSuccess: onClose });
                        }}
                    >
                        {t('courses.members.add')}
                    </Button>
                </>
            }
        >
            <Stack gap={4}>
                <RoleSelect
                    roles={roles}
                    value={form.data.role}
                    error={form.errors.role}
                    onChange={(role) => {
                        form.setData('role', role);
                    }}
                />
                <PeoplePicker label={t('courses.members.search')} searchUrl={`${path}/candidates`} chosen={people} onChange={setPeople} />
            </Stack>
        </Dialog>
    );
}

interface RoleDialogProps {
    readonly member: Member;
    readonly roles: MembersProps['roles'];
    readonly onClose: () => void;
}

function RoleDialog({ member, roles, onClose }: RoleDialogProps): ReactNode {
    const t = useCourseT();
    const form = useForm<{ role: Role }>({ role: member.role });

    return (
        <Dialog
            open
            onClose={onClose}
            title={t('courses.members.change_role')}
            description={member.name}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button
                        variant="primary"
                        busyLabel={form.processing && t('ui.saving')}
                        onClick={() => {
                            form.put(`/members/${member.id}`, { preserveScroll: true, onSuccess: onClose });
                        }}
                    >
                        {t('ui.save')}
                    </Button>
                </>
            }
        >
            <RoleSelect
                roles={roles}
                value={form.data.role}
                error={form.errors.role}
                onChange={(role) => {
                    form.setData('role', role);
                }}
            />
        </Dialog>
    );
}

interface RoleSelectProps {
    readonly roles: MembersProps['roles'];
    readonly value: Role;
    readonly error: string | undefined;
    readonly onChange: (role: Role) => void;
}

function RoleSelect({ roles, value, error, onChange }: RoleSelectProps): ReactNode {
    const t = useCourseT();

    return (
        <Select
            wide
            label={t('courses.members.role')}
            value={value}
            error={error}
            options={roles.map((role) => ({ value: role, label: t(`courses.role.${role}`) }))}
            onChange={(event) => {
                const role = roles.find((key) => key === event.target.value);

                if (role !== undefined) {
                    onChange(role);
                }
            }}
        />
    );
}
