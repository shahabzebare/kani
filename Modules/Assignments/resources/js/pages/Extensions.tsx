import { router, useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { joinFacts, useFormat } from '@/i18n';
import { Alert, Avatar, Button, ChoiceGroup, Code, ConfirmDialog, CourseFrame, DataTable, Dialog, EmptyState, Form, Menu, Pagination, PeoplePicker, Radio, Row, Select, TextArea, TextField, type Column, type CourseHeader, type Person } from '@/ui';

import type { Assignment, Pages } from '../components/types';
import { useAssignmentT } from '../components/words';
import { listUrl } from '../listUrl';

import '../components/assignment.css';

interface Group {
    readonly id: number;
    readonly name: string;
}

/** ExtensionRowData on the server. */
interface Extension {
    readonly id: number;
    /** Null for a group. */
    readonly studentId: number | null;
    readonly groupId: number | null;
    readonly name: string;
    readonly initials: string | null;
    readonly studentNumber: string | null;
    readonly dueAt: string;
    /** "2027-01-20T09:00", at the university's clock. */
    readonly dueAtLocal: string;
    readonly reason: string;
    readonly savedBy: string | null;
    readonly savedAt: string;
}

interface ExtensionsProps {
    readonly course: CourseHeader;
    readonly assignment: Assignment;
    readonly dueAtLocal: string | null;
    readonly extensions: readonly Extension[];
    readonly pages: Pages;
    readonly groups: readonly Group[];
    /** Students to start with, when the teacher comes from their work. */
    readonly chosen: readonly Person[];
}

type Open = { readonly kind: 'form'; readonly extension: Extension | null } | { readonly kind: 'remove'; readonly extension: Extension };

export default function Extensions({ course, assignment, dueAtLocal, extensions, pages, groups, chosen }: ExtensionsProps): ReactNode {
    const t = useAssignmentT();
    const { deadline } = useFormat();
    const path = `/assignments/${assignment.id}`;
    const refusal = assignment.dueAt === null ? 'no_due_date' : assignment.gradesAreFinal ? 'grades_final' : null;
    const [open, setOpen] = useState<Open | null>(chosen.length > 0 && refusal === null ? { kind: 'form', extension: null } : null);
    const close = (): void => {
        setOpen(null);
    };
    const add = refusal === null ? (
        <Button
            variant="primary"
            icon="plus"
            onClick={() => {
                setOpen({ kind: 'form', extension: null });
            }}
        >
            {t('assignments.extensions.new')}
        </Button>
    ) : null;
    const actions: Column<Extension> = {
        key: 'actions',
        header: '',
        cell: (extension) => (
            <Menu
                label={t('assignments.extensions.actions_for', { name: extension.name })}
                items={[
                    {
                        key: 'change',
                        label: t('assignments.extensions.change'),
                        icon: 'edit',
                        onSelect: () => {
                            setOpen({ kind: 'form', extension });
                        },
                    },
                    {
                        key: 'remove',
                        label: t('assignments.extensions.remove'),
                        icon: 'trash',
                        danger: true,
                        separated: true,
                        onSelect: () => {
                            setOpen({ kind: 'remove', extension });
                        },
                    },
                ]}
            />
        ),
    };
    const columns: readonly [Column<Extension>, ...Column<Extension>[]] = [
        {
            key: 'who',
            header: t('assignments.extensions.who'),
            cell: ({ name, initials, studentNumber }) => (
                <span className="k-person">
                    {initials === null ? null : <Avatar name={name} initials={initials} size="sm" />}
                    <span>
                        <bdi>{name}</bdi>
                        {studentNumber === null ? null : (
                            <>
                                {' '}
                                <Code>{studentNumber}</Code>
                            </>
                        )}
                    </span>
                </span>
            ),
        },
        { key: 'due', header: t('assignments.extensions.due'), cell: ({ dueAt }) => deadline(dueAt) },
        { key: 'reason', header: t('assignments.extensions.reason'), cell: ({ reason }) => <bdi>{reason}</bdi> },
        { key: 'by', header: t('assignments.extensions.given_by'), cell: ({ savedBy, savedAt }) => joinFacts([savedBy, deadline(savedAt)]) },
        ...(refusal === null ? [actions] : []),
    ];

    return (
        <CourseFrame
            course={course}
            title={t('assignments.extensions.title')}
            trail={[{ label: assignment.title, href: `${path}/submissions` }]}
            meta={assignment.dueAt === null ? null : t('assignments.extensions.class_due', { time: deadline(assignment.dueAt) })}
            actions={extensions.length === 0 ? null : add}
        >
            {refusal === null ? null : <Alert icon="lock" title={t(`assignments.extensions.${refusal}`)} />}
            {extensions.length === 0 ? (
                <EmptyState title={t('assignments.extensions.empty')} actions={add ?? undefined}>
                    {t('assignments.extensions.empty_text')}
                </EmptyState>
            ) : (
                <>
                    <DataTable cards caption={t('assignments.extensions.title')} rows={extensions} rowKey={({ id }) => id} columns={columns} />
                    {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(`${path}/extensions`, { page }, { page: 1 })} /> : null}
                </>
            )}
            <Alert title={t('assignments.extensions.rule')}>
                <p>{t('assignments.extensions.rule_text')}</p>
            </Alert>
            {open?.kind === 'form' ? <ExtensionDialog path={path} extension={open.extension} dueAtLocal={dueAtLocal} groups={groups} chosen={chosen} onClose={close} /> : null}
            {open?.kind === 'remove' ? (
                <ConfirmDialog
                    open
                    destructive
                    onClose={close}
                    title={t('assignments.extensions.remove_title', { name: open.extension.name })}
                    description={t('assignments.extensions.remove_text')}
                    confirmLabel={t('assignments.extensions.remove')}
                    onConfirm={() => {
                        close();
                        router.delete(`${path}/extensions/${open.extension.id}`, { preserveScroll: true });
                    }}
                />
            ) : null}
        </CourseFrame>
    );
}

interface ExtensionDialogProps {
    readonly path: string;
    /** Null for a new one. */
    readonly extension: Extension | null;
    readonly dueAtLocal: string | null;
    readonly groups: readonly Group[];
    readonly chosen: readonly Person[];
    readonly onClose: () => void;
}

function ExtensionDialog({ path, extension, dueAtLocal, groups, chosen, onClose }: ExtensionDialogProps): ReactNode {
    const t = useAssignmentT();
    const [kind, setKind] = useState<'students' | 'group'>(extension !== null && extension.groupId !== null ? 'group' : 'students');
    const [people, setPeople] = useState(chosen);
    const [groupId, setGroupId] = useState(extension?.groupId ?? null);
    const form = useForm({ dueAt: extension?.dueAtLocal ?? dueAtLocal ?? '', reason: extension?.reason ?? '' });
    const errors: Readonly<Partial<Record<string, string>>> = form.errors;
    const studentIds = extension !== null && extension.studentId !== null ? [extension.studentId] : people.map(({ id }) => id);
    const hasSomebody = kind === 'group' ? groupId !== null : studentIds.length > 0;

    const save = (): void => {
        const who = kind === 'group' ? { groupId } : { studentIds };

        form.transform((data) => ({ ...data, ...who }));
        form.put(`${path}/extensions`, { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={extension === null ? t('assignments.extensions.new') : t('assignments.extensions.change_title', { name: extension.name })}
            description={t('assignments.extensions.save_note')}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button variant="primary" disabled={!hasSomebody} busyLabel={form.processing && t('ui.saving')} onClick={save}>
                        {t('assignments.extensions.save')}
                    </Button>
                </>
            }
        >
            <Form onSubmit={save}>
                {extension !== null || groups.length === 0 ? null : (
                    <ChoiceGroup legend={t('assignments.extensions.who_question')}>
                        <Row>
                            {(['students', 'group'] as const).map((value) => (
                                <Radio
                                    key={value}
                                    name="kind"
                                    label={t(`assignments.extensions.${value}`)}
                                    checked={kind === value}
                                    onChange={() => {
                                        setKind(value);
                                    }}
                                />
                            ))}
                        </Row>
                    </ChoiceGroup>
                )}
                {extension === null && kind === 'students' ? (
                    <PeoplePicker label={t('assignments.extensions.find')} searchUrl={`${path}/extensions/students`} chosen={people} onChange={setPeople} />
                ) : null}
                {extension === null && kind === 'group' ? (
                    <Select
                        wide
                        label={t('assignments.extensions.group')}
                        value={groupId === null ? '' : String(groupId)}
                        options={[{ value: '', label: t('assignments.extensions.choose_group') }, ...groups.map(({ id, name }) => ({ value: String(id), label: name }))]}
                        onChange={(event) => {
                            setGroupId(event.target.value === '' ? null : Number(event.target.value));
                        }}
                    />
                ) : null}
                {errors['studentIds'] === undefined && errors['groupId'] === undefined ? null : <Alert tone="danger" title={errors['studentIds'] ?? errors['groupId'] ?? ''} />}
                <TextField
                    wide
                    required
                    type="datetime-local"
                    label={t('assignments.extensions.due')}
                    hint={t('assignments.extensions.due_hint')}
                    min={dueAtLocal ?? undefined}
                    value={form.data.dueAt}
                    error={errors['dueAt']}
                    onChange={(event) => {
                        form.setData('dueAt', event.target.value);
                    }}
                />
                <TextArea
                    wide
                    required
                    rows={2}
                    minLength={5}
                    maxLength={500}
                    label={t('assignments.extensions.reason')}
                    hint={t('assignments.extensions.reason_hint')}
                    value={form.data.reason}
                    error={errors['reason']}
                    onChange={(event) => {
                        form.setData('reason', event.target.value);
                    }}
                />
            </Form>
        </Dialog>
    );
}
