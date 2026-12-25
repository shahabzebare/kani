import { router, useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { joinFacts, useFormat } from '@/i18n';
import { Alert, Avatar, Button, ChoiceGroup, Code, ConfirmDialog, CourseFrame, DataTable, Dialog, EmptyState, Form, Menu, Pagination, PeoplePicker, Radio, Row, Select, TextArea, TextField, type Column, type Person } from '@/ui';

import type { QuizPageProps } from '../components/types';
import { useQuizT } from '../components/words';
import { listUrl } from '../listUrl';

interface Group {
    readonly id: number;
    readonly name: string;
}

/** ExtensionRowData on the server. What is null is as for the class. */
interface Extension {
    readonly id: number;
    /** Null for a group. */
    readonly studentId: number | null;
    readonly groupId: number | null;
    readonly name: string;
    readonly initials: string | null;
    readonly studentNumber: string | null;
    readonly opensAt: string | null;
    readonly closesAt: string | null;
    /** "2027-01-20T09:00", at the university's clock. */
    readonly opensAtLocal: string | null;
    readonly closesAtLocal: string | null;
    readonly extraMinutes: number | null;
    readonly reason: string;
    readonly savedBy: string | null;
    readonly savedAt: string;
}

interface ClassTimes {
    readonly opensAt: string | null;
    readonly closesAt: string | null;
    readonly timeLimit: number | null;
}

type ExtensionsProps = QuizPageProps & {
    readonly times: ClassTimes;
    /** Whether right answers wait for the last student. */
    readonly holdsAnswers: boolean;
    readonly extensions: readonly Extension[];
    readonly pages: { readonly page: number; readonly perPage: number; readonly total: number };
    readonly groups: readonly Group[];
    /** Students to start with. */
    readonly chosen: readonly Person[];
};

type Open = { readonly kind: 'form'; readonly extension: Extension | null } | { readonly kind: 'remove'; readonly extension: Extension };

export default function Extensions({ course, item, times, holdsAnswers, extensions, pages, groups, chosen }: ExtensionsProps): ReactNode {
    const t = useQuizT();
    const { deadline, number } = useFormat();
    const path = `/quizzes/${item.id}`;
    const asClass = t('quizzes.extensions.like_class');
    const [open, setOpen] = useState<Open | null>(chosen.length > 0 ? { kind: 'form', extension: null } : null);
    const close = (): void => {
        setOpen(null);
    };
    const add = (
        <Button
            variant="primary"
            icon="plus"
            onClick={() => {
                setOpen({ kind: 'form', extension: null });
            }}
        >
            {t('quizzes.extensions.new')}
        </Button>
    );
    const columns: readonly [Column<Extension>, ...Column<Extension>[]] = [
        {
            key: 'who',
            header: t('quizzes.extensions.who'),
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
        { key: 'opens', header: t('quizzes.extensions.opens'), cell: ({ opensAt }) => (opensAt === null ? asClass : deadline(opensAt)) },
        { key: 'closes', header: t('quizzes.extensions.closes'), cell: ({ closesAt }) => (closesAt === null ? asClass : deadline(closesAt)) },
        { key: 'extra', header: t('quizzes.extensions.extra'), kind: 'number', cell: ({ extraMinutes }) => (extraMinutes === null ? '—' : <bdi dir="ltr">+{number(extraMinutes)}</bdi>) },
        { key: 'reason', header: t('quizzes.extensions.reason'), cell: ({ reason }) => <bdi>{reason}</bdi> },
        { key: 'by', header: t('quizzes.extensions.given_by'), cell: ({ savedBy, savedAt }) => joinFacts([savedBy, deadline(savedAt)]) },
        {
            key: 'actions',
            header: '',
            cell: (extension) => (
                <Menu
                    label={t('quizzes.extensions.actions_for', { name: extension.name })}
                    items={[
                    {
                        key: 'change',
                        label: t('quizzes.extensions.change'),
                        icon: 'edit',
                        onSelect: () => {
                            setOpen({ kind: 'form', extension });
                        },
                    },
                        {
                            key: 'remove',
                            label: t('quizzes.extensions.remove'),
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
        },
    ];

    return (
        <CourseFrame
            course={course}
            title={t('quizzes.extensions.title')}
            trail={[{ label: item.title, href: path }]}
            meta={joinFacts([
                times.opensAt === null ? null : `${t('quizzes.facts.opens')}: ${deadline(times.opensAt)}`,
                times.closesAt === null ? null : `${t('quizzes.facts.closes')}: ${deadline(times.closesAt)}`,
                times.timeLimit === null ? null : t.plural('quizzes.minutes', times.timeLimit),
            ])}
            actions={extensions.length === 0 ? null : add}
        >
            {extensions.length === 0 ? (
                <EmptyState title={t('quizzes.extensions.empty')} actions={add}>
                    {t('quizzes.extensions.empty_text')}
                </EmptyState>
            ) : (
                <>
                    <DataTable cards caption={t('quizzes.extensions.title')} rows={extensions} rowKey={({ id }) => id} columns={columns} />
                    {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(`${path}/extensions`, { page })} /> : null}
                </>
            )}
            <Alert title={t('quizzes.extensions.rule')}>
                <p>{t('quizzes.extensions.rule_text')}</p>
                {holdsAnswers ? <p>{t('quizzes.extensions.holds_answers')}</p> : null}
            </Alert>
            {open?.kind === 'form' ? <ExtensionDialog path={path} extension={open.extension} times={times} groups={groups} chosen={chosen} onClose={close} /> : null}
            {open?.kind === 'remove' ? (
                <ConfirmDialog
                    open
                    destructive
                    onClose={close}
                    title={t('quizzes.extensions.remove_title', { name: open.extension.name })}
                    description={t('quizzes.extensions.remove_text')}
                    confirmLabel={t('quizzes.extensions.remove')}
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
    readonly times: ClassTimes;
    readonly groups: readonly Group[];
    readonly chosen: readonly Person[];
    readonly onClose: () => void;
}

function ExtensionDialog({ path, extension, times, groups, chosen, onClose }: ExtensionDialogProps): ReactNode {
    const t = useQuizT();
    const { deadline } = useFormat();
    const [kind, setKind] = useState<'students' | 'group'>(extension !== null && extension.groupId !== null ? 'group' : 'students');
    const [people, setPeople] = useState(chosen);
    const [groupId, setGroupId] = useState(extension?.groupId ?? null);
    const form = useForm({ opensAt: extension?.opensAtLocal ?? '', closesAt: extension?.closesAtLocal ?? '', extraMinutes: extension?.extraMinutes?.toString() ?? '', reason: extension?.reason ?? '' });
    const errors: Readonly<Partial<Record<string, string>>> = form.errors;
    const studentIds = extension !== null && extension.studentId !== null ? [extension.studentId] : people.map(({ id }) => id);
    const hasSomebody = kind === 'group' ? groupId !== null : studentIds.length > 0;
    const asClass = (time: string | null): string => t('quizzes.extensions.as_class', { time: time === null ? t('quizzes.extensions.no_time') : deadline(time) });

    const save = (): void => {
        const who = kind === 'group' ? { groupId } : { studentIds };

        form.transform((data) => ({ ...data, ...who }));
        form.put(`${path}/extensions`, { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={extension === null ? t('quizzes.extensions.new') : t('quizzes.extensions.change_title', { name: extension.name })}
            description={t('quizzes.extensions.save_note')}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button variant="primary" disabled={!hasSomebody} busyLabel={form.processing && t('ui.saving')} onClick={save}>
                        {t('quizzes.extensions.save')}
                    </Button>
                </>
            }
        >
            <Form onSubmit={save}>
                {extension !== null || groups.length === 0 ? null : (
                    <ChoiceGroup legend={t('quizzes.extensions.who_question')}>
                        <Row>
                            {(['students', 'group'] as const).map((value) => (
                                <Radio
                                    key={value}
                                    name="kind"
                                    label={t(`quizzes.extensions.${value}`)}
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
                    <PeoplePicker label={t('quizzes.extensions.find')} searchUrl={`${path}/extensions/students`} chosen={people} onChange={setPeople} />
                ) : null}
                {extension === null && kind === 'group' ? (
                    <Select
                        wide
                        label={t('quizzes.extensions.group')}
                        value={groupId === null ? '' : String(groupId)}
                        options={[{ value: '', label: t('quizzes.extensions.choose_group') }, ...groups.map(({ id, name }) => ({ value: String(id), label: name }))]}
                        onChange={(event) => {
                            setGroupId(event.target.value === '' ? null : Number(event.target.value));
                        }}
                    />
                ) : null}
                {errors['studentIds'] === undefined && errors['groupId'] === undefined ? null : <Alert tone="danger" title={errors['studentIds'] ?? errors['groupId'] ?? ''} />}
                {times.timeLimit === null ? null : (
                    <TextField
                        wide
                        type="number"
                        inputMode="numeric"
                        min={1}
                        max={1440}
                        label={t('quizzes.extensions.extra')}
                        hint={t('quizzes.extensions.extra_hint')}
                        value={form.data.extraMinutes}
                        error={errors['extraMinutes']}
                        onChange={(event) => {
                            form.setData('extraMinutes', event.target.value);
                        }}
                    />
                )}
                <TextField
                    wide
                    type="datetime-local"
                    label={t('quizzes.extensions.closes')}
                    hint={asClass(times.closesAt)}
                    value={form.data.closesAt}
                    error={errors['closesAt'] ?? (times.timeLimit === null ? errors['extraMinutes'] : undefined)}
                    onChange={(event) => {
                        form.setData('closesAt', event.target.value);
                    }}
                />
                <TextField
                    wide
                    type="datetime-local"
                    label={t('quizzes.extensions.opens')}
                    hint={asClass(times.opensAt)}
                    value={form.data.opensAt}
                    error={errors['opensAt']}
                    onChange={(event) => {
                        form.setData('opensAt', event.target.value);
                    }}
                />
                <TextArea
                    wide
                    required
                    rows={2}
                    minLength={5}
                    maxLength={500}
                    label={t('quizzes.extensions.reason')}
                    hint={t('quizzes.extensions.reason_hint')}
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
