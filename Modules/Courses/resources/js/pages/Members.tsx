import { router, useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { joinFacts, useFormat } from '@/i18n';
import { Alert, Avatar, Badge, Button, ButtonLink, Code, ConfirmDialog, CourseFrame, DataTable, Dialog, EmptyState, FilterChips, GroupSelect, Menu, Pagination, Row, Select, Stack, type Column, type CourseHeader, type GroupPicker, type MenuItem } from '@/ui';

import { AddToGroupDialog, type Candidate } from '../components/AddToGroupDialog';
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
    /** Names of groups. Empty for students, who don't see the groups of others. */
    readonly groups: readonly string[];
    readonly canManage: boolean;
}

interface MembersProps {
    readonly course: CourseHeader;
    readonly members: readonly Member[];
    readonly pages: Pages;
    readonly filter: { readonly search: string | null; readonly role: Role | null };
    readonly counts: Readonly<Record<Role, number>>;
    readonly groups: GroupPicker;
    /** The page with all groups. Null for students. */
    readonly groupsUrl: string | null;
    /** Who could join the chosen group. Loaded when the dialog opens. */
    readonly candidates?: readonly Candidate[];
    readonly showsIdentity: boolean;
    /** The roles the reader may give. Empty for people who can't add anyone. */
    readonly roles: readonly Role[];
    /** Where staff make access slips for members with a new account. Null for everybody else. */
    readonly activationUrl: string | null;
}

type Open = { readonly kind: 'add' | 'add-to-group' } | { readonly kind: 'role' | 'remove' | 'move'; readonly member: Member };

const allRoles = ['student', 'teacher', 'assistant', 'viewer'] as const;

export default function Members({ course, members, pages, filter, counts, groups, groupsUrl, candidates, showsIdentity, roles, activationUrl }: MembersProps): ReactNode {
    const t = useCourseT();
    const { number, deadline } = useFormat();
    const [open, setOpen] = useState<Open | null>(null);
    const [problem, setProblem] = useState<string>();
    const path = `/courses/${course.id}/members`;
    const query = { ...filter, group: groups.selected };
    const group = groups.groups.find(({ id }) => id === groups.selected);
    // Changing groups needs the same right as adding people to the course.
    const managed = roles.length > 0 ? group : undefined;

    const close = (): void => {
        setOpen(null);
    };
    const show = (changes: Partial<typeof query>): void => {
        router.visit(listUrl(path, { ...query, ...changes }), { preserveState: true, preserveScroll: true });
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
    const groupNames: Column<Member> = { key: 'groups', header: t('courses.groups.title'), cell: (member) => (member.groups.length === 0 ? '—' : joinFacts(member.groups)) };
    const itemsFor = (member: Member): readonly MenuItem[] => [
        ...(managed === undefined
            ? []
            : [
                  ...(groups.groups.length > 1
                      ? [
                            {
                                key: 'move',
                                label: t('courses.groups.move'),
                                icon: 'users' as const,
                                onSelect: () => {
                                    setOpen({ kind: 'move', member });
                                },
                            },
                        ]
                      : []),
                  {
                      key: 'leave',
                      label: t('courses.groups.remove'),
                      icon: 'close' as const,
                      onSelect: () => {
                          router.delete(`/groups/${managed.id}/members/${member.id}`, options);
                      },
                  },
              ]),
        ...(member.canManage
            ? [
                  {
                      key: 'role',
                      label: t('courses.members.change_role'),
                      icon: 'users' as const,
                      separated: managed !== undefined,
                      onSelect: () => {
                          setOpen({ kind: 'role', member });
                      },
                  },
                  {
                      key: 'suspend',
                      label: t(member.isSuspended ? 'courses.members.reactivate' : 'courses.members.suspend'),
                      icon: member.isSuspended ? ('check' as const) : ('lock' as const),
                      onSelect: () => {
                          router.put(`/members/${member.id}`, { isSuspended: !member.isSuspended }, options);
                      },
                  },
                  {
                      key: 'remove',
                      label: t('courses.members.remove'),
                      icon: 'trash' as const,
                      danger: true,
                      separated: true,
                      onSelect: () => {
                          setOpen({ kind: 'remove', member });
                      },
                  },
              ]
            : []),
    ];
    const actions: Column<Member> = {
        key: 'actions',
        header: '',
        cell: (member) => {
            const items = itemsFor(member);

            return items.length === 0 ? null : <Menu label={t('courses.section_actions', { name: member.name })} items={items} />;
        },
    };
    const addToGroup = (
        <Button
            variant="primary"
            icon="plus"
            onClick={() => {
                router.reload({ only: ['candidates'] });
                setOpen({ kind: 'add-to-group' });
            }}
        >
            {t('courses.groups.add')}
        </Button>
    );
    const isEmptyGroup = group !== undefined && allRoles.every((key) => counts[key] === 0);

    return (
        <CourseFrame
            course={course}
            tab="members"
            actions={
                <Row>
                    {activationUrl === null ? null : <ButtonLink href={activationUrl}>{t('courses.members.activate')}</ButtonLink>}
                    {groupsUrl === null ? null : (
                        <ButtonLink icon="users" href={groupsUrl}>
                            {t('courses.groups.title')}
                        </ButtonLink>
                    )}
                    {managed === undefined || isEmptyGroup ? null : addToGroup}
                    {roles.length === 0 || managed !== undefined ? null : (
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
            >
                {groups.groups.length === 0 ? undefined : (
                    <GroupSelect
                        picker={groups}
                        onChange={(chosen) => {
                            show({ group: chosen });
                        }}
                    />
                )}
            </SearchForm>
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
            {isEmptyGroup ? (
                <EmptyState title={t('courses.groups.is_empty')} actions={managed === undefined ? undefined : addToGroup}>
                    {managed === undefined ? null : t('courses.groups.is_empty_text')}
                </EmptyState>
            ) : null}
            {!isEmptyGroup && members.length === 0 ? <EmptyState title={t('courses.members.none')}>{t('courses.members.none_text')}</EmptyState> : null}
            {members.length === 0 ? null : (
                <>
                    <DataTable
                        cards
                        caption={t('courses.tab.members')}
                        rows={members}
                        rowKey={({ id }) => id}
                        columns={[
                            name,
                            role,
                            ...(groupsUrl !== null && groups.groups.length > 0 ? [groupNames] : []),
                            ...(showsIdentity ? identity : []),
                            ...(members.some((member) => itemsFor(member).length > 0) ? [actions] : []),
                        ]}
                    />
                    <Pagination {...pages} hrefFor={(page) => listUrl(path, { ...query, page })} />
                </>
            )}
            {open?.kind === 'add' ? <AddMembersDialog path={path} roles={roles} onClose={close} /> : null}
            {open?.kind === 'add-to-group' && managed !== undefined ? <AddToGroupDialog group={managed} candidates={candidates} onClose={close} /> : null}
            {open?.kind === 'move' && managed !== undefined ? <MoveToGroupDialog member={open.member} from={managed.id} groups={groups.groups} onClose={close} /> : null}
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

interface MoveToGroupDialogProps {
    readonly member: Member;
    readonly from: number;
    readonly groups: GroupPicker['groups'];
    readonly onClose: () => void;
}

function MoveToGroupDialog({ member, from, groups, onClose }: MoveToGroupDialogProps): ReactNode {
    const t = useCourseT();
    const others = groups.filter(({ id }) => id !== from);
    const form = useForm({ groupId: others[0]?.id ?? 0 });

    return (
        <Dialog
            open
            onClose={onClose}
            title={t('courses.groups.move')}
            description={member.name}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button
                        variant="primary"
                        busyLabel={form.processing && t('ui.saving')}
                        onClick={() => {
                            form.put(`/groups/${from}/members/${member.id}`, { preserveScroll: true, onSuccess: onClose });
                        }}
                    >
                        {t('courses.groups.move_action')}
                    </Button>
                </>
            }
        >
            <Select
                wide
                label={t('ui.group')}
                value={String(form.data.groupId)}
                error={form.errors.groupId}
                options={others.map(({ id, name }) => ({ value: String(id), label: name }))}
                onChange={(event) => {
                    form.setData('groupId', Number(event.target.value));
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
