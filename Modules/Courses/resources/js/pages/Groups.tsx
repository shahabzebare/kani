import { router, useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { joinFacts, useFormat } from '@/i18n';
import { Alert, AppLink, Button, ButtonLink, ConfirmDialog, CourseFrame, DataTable, Dialog, EmptyState, Form, Menu, Row, TextField, type Column, type CourseHeader } from '@/ui';

import { useCourseT } from '../components/words';

/** GroupRowData on the server. */
interface Group {
    readonly id: number;
    readonly name: string;
    readonly students: number;
    readonly staff: readonly string[];
}

interface GroupsProps {
    readonly course: CourseHeader;
    readonly groups: readonly Group[];
    /** How many students are in no group. */
    readonly withoutGroup: number;
    readonly canManage: boolean;
}

type Open = { readonly kind: 'form'; readonly group: Group | null } | { readonly kind: 'delete'; readonly group: Group };

export default function Groups({ course, groups, withoutGroup, canManage }: GroupsProps): ReactNode {
    const t = useCourseT();
    const { number } = useFormat();
    const [open, setOpen] = useState<Open | null>(null);
    const people = `/courses/${course.id}/members`;

    const close = (): void => {
        setOpen(null);
    };
    const add = canManage ? (
        <Button
            variant="primary"
            icon="plus"
            onClick={() => {
                setOpen({ kind: 'form', group: null });
            }}
        >
            {t('courses.groups.new')}
        </Button>
    ) : null;
    const actions: Column<Group> = {
        key: 'actions',
        header: '',
        cell: (group) => (
            <Menu
                label={t('courses.section_actions', { name: group.name })}
                items={[
                    {
                        key: 'rename',
                        label: t('courses.groups.rename'),
                        icon: 'edit',
                        onSelect: () => {
                            setOpen({ kind: 'form', group });
                        },
                    },
                    {
                        key: 'delete',
                        label: t('courses.delete'),
                        icon: 'trash',
                        danger: true,
                        separated: true,
                        onSelect: () => {
                            setOpen({ kind: 'delete', group });
                        },
                    },
                ]}
            />
        ),
    };

    return (
        <CourseFrame course={course} title={t('courses.groups.title')} trail={[{ label: t('courses.tab.members'), href: people }]} actions={groups.length === 0 ? null : add}>
            {groups.length === 0 ? (
                <EmptyState title={t('courses.groups.empty')} actions={add ?? undefined}>
                    {t(canManage ? 'courses.groups.empty_text' : 'courses.groups.empty_readonly')}
                </EmptyState>
            ) : (
                <>
                    {withoutGroup === 0 ? null : (
                        <Alert title={t('courses.groups.without', { count: withoutGroup })}>
                            <Row>
                                <ButtonLink size="sm" href={`${people}?group=0`}>
                                    {t('courses.groups.show_without')}
                                </ButtonLink>
                            </Row>
                        </Alert>
                    )}
                    <DataTable
                        cards
                        caption={t('courses.groups.title')}
                        rows={groups}
                        rowKey={({ id }) => id}
                        columns={[
                            {
                                key: 'name',
                                header: t('courses.groups.name'),
                                cell: ({ id, name }) => (
                                    <AppLink href={`${people}?group=${id}`}>
                                        <bdi>{name}</bdi>
                                    </AppLink>
                                ),
                            },
                            { key: 'students', header: t('courses.groups.students'), kind: 'number', cell: ({ students }) => number(students) },
                            { key: 'staff', header: t('courses.groups.staff'), cell: ({ staff }) => (staff.length === 0 ? '—' : joinFacts(staff)) },
                            ...(canManage ? [actions] : []),
                        ]}
                    />
                </>
            )}
            {open?.kind === 'form' ? <GroupDialog courseId={course.id} group={open.group} onClose={close} /> : null}
            {open?.kind === 'delete' ? (
                <ConfirmDialog
                    open
                    destructive
                    onClose={close}
                    title={t('courses.groups.delete_title', { name: open.group.name })}
                    description={t('courses.groups.delete_text')}
                    confirmLabel={t('courses.delete')}
                    onConfirm={() => {
                        close();
                        router.delete(`/groups/${open.group.id}`, { preserveScroll: true });
                    }}
                />
            ) : null}
        </CourseFrame>
    );
}

function GroupDialog({ courseId, group, onClose }: { readonly courseId: number; readonly group: Group | null; readonly onClose: () => void }): ReactNode {
    const t = useCourseT();
    const form = useForm({ name: group?.name ?? '' });

    const save = (): void => {
        if (group === null) {
            // The answer is the page of the new group, where people are added.
            form.post(`/courses/${courseId}/groups`);
        } else {
            form.put(`/groups/${group.id}`, { preserveScroll: true, onSuccess: onClose });
        }
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={t(group === null ? 'courses.groups.new' : 'courses.groups.rename')}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button variant="primary" busyLabel={form.processing && t('ui.saving')} onClick={save}>
                        {t('ui.save')}
                    </Button>
                </>
            }
        >
            <Form onSubmit={save}>
                <TextField
                    wide
                    label={t('courses.groups.name')}
                    hint={t('courses.groups.name_hint')}
                    value={form.data.name}
                    error={form.errors.name}
                    maxLength={100}
                    onChange={(event) => {
                        form.setData('name', event.target.value);
                    }}
                />
            </Form>
        </Dialog>
    );
}
