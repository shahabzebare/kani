import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { joinFacts, useFormat } from '@/i18n';
import {
    Alert,
    AppLink,
    Avatar,
    Button,
    ButtonAnchor,
    ButtonLink,
    Code,
    ConfirmDialog,
    CourseFrame,
    DataTable,
    EmptyState,
    FilterChips,
    Form,
    GroupSelect,
    Menu,
    Pagination,
    Row,
    Select,
    TextField,
    type Column,
    type CourseHeader,
    type GroupPicker,
    type MenuItem,
} from '@/ui';

import { GradingBadge } from '../components/GradingBadge';
import { useLateWords } from '../components/lateWords';
import type { Assignment, Pages, QueueCounts, QueueFilter, QueueRow, QueueSort } from '../components/types';
import { useAssignmentT } from '../components/words';
import { listUrl } from '../listUrl';
import { readPoints } from '../readPoints';

import '../components/assignment.css';

interface QueueProps {
    readonly course: CourseHeader;
    readonly assignment: Assignment;
    readonly counts: QueueCounts;
    readonly rows: readonly QueueRow[];
    readonly pages: Pages;
    readonly filter: { readonly filter: QueueFilter; readonly sort: QueueSort; readonly search: string | null; readonly group: number | null };
    readonly groups: GroupPicker;
    readonly canGrade: boolean;
    readonly canRelease: boolean;
    readonly editUrl: string | null;
}

/** Grades typed in the table and not saved yet, by student. */
type Typed = Readonly<Record<number, string>>;

const usual = { filter: 'all', sort: 'name', page: 1 } as const;

export default function Queue({ course, assignment, counts, rows, pages, filter, groups, canGrade, canRelease, editUrl }: QueueProps): ReactNode {
    const t = useAssignmentT();
    const { deadline, number } = useFormat();
    const late = useLateWords();
    const [search, setSearch] = useState(filter.search ?? '');
    const [typed, setTyped] = useState<Typed>({});
    const [problems, setProblems] = useState<Readonly<Record<string, string>>>({});
    const [saving, setSaving] = useState(false);
    const [releasing, setReleasing] = useState(false);

    const path = `/assignments/${assignment.id}/submissions`;
    const { maxPoints, lateRules, dueAt, gradesAreFinal } = assignment;
    const changed = rows.filter(({ studentId, points }) => typed[studentId] !== undefined && typed[studentId] !== (points === null ? '' : String(points)));
    const changes = canGrade && !gradesAreFinal;

    const show = (next: Partial<QueueProps['filter']>): void => {
        router.visit(listUrl(path, { ...filter, ...next }, usual), { preserveState: true, preserveScroll: true });
    };
    const options = {
        preserveScroll: true,
        preserveState: true,
        onStart: () => {
            setProblems({});
        },
        onError: (errors: Record<string, string>) => {
            setProblems(errors);
        },
    };
    const save = (): void => {
        setSaving(true);
        router.put(
            `/assignments/${assignment.id}/grades`,
            { rows: changed.map(({ studentId, gradeVersion }) => ({ studentId, version: gradeVersion, points: typed[studentId] ?? '' })) },
            {
                ...options,
                onSuccess: () => {
                    setTyped({});
                },
                onError: (errors) => {
                    // What was saved is no longer waiting. What was refused stays as it was typed.
                    setTyped((current) => Object.fromEntries(Object.entries(current).filter(([studentId]) => `rows.${studentId}` in errors)));
                    setProblems(errors);
                },
                onFinish: () => {
                    setSaving(false);
                },
            },
        );
    };

    const waiting = rows.find(({ status }) => status === 'needs_grading');
    const inGroup = { group: filter.group };
    const nextUrl = listUrl(waiting === undefined ? path : (waiting.url.split('?')[0] ?? path), { filter: 'needs_grading', ...inGroup });
    const general = Object.entries(problems).find(([key]) => !key.startsWith('rows.'))?.[1];

    const actionsOf = ({ studentId, isLocked, isReleased, status }: QueueRow): readonly MenuItem[] => {
        const chosen = { studentIds: [studentId] };
        const collects = assignment.acceptsFiles || assignment.acceptsText;

        return [
            ...(canRelease && status === 'graded' && !isReleased
                ? [
                      {
                          key: 'release',
                          label: t('assignments.release.one'),
                          icon: 'check' as const,
                          onSelect: () => {
                              router.post(`/assignments/${assignment.id}/releases`, chosen, options);
                          },
                      },
                  ]
                : []),
            ...(changes && dueAt !== null
                ? [
                      {
                          key: 'extension',
                          label: t('assignments.extensions.new'),
                          icon: 'clock' as const,
                          onSelect: () => {
                              router.visit(`/assignments/${assignment.id}/extensions?student=${studentId}`);
                          },
                      },
                  ]
                : []),
            ...(changes && collects && assignment.requireSubmit && (status === 'graded' || status === 'needs_grading')
                ? [
                      {
                          key: 'return',
                          label: t('assignments.return.action'),
                          icon: 'edit' as const,
                          onSelect: () => {
                              router.post(`/assignments/${assignment.id}/returns`, chosen, options);
                          },
                      },
                  ]
                : []),
            ...(changes && collects
                ? [
                      {
                          key: 'lock',
                          label: t(isLocked ? 'assignments.lock.off' : 'assignments.lock.on'),
                          icon: 'lock' as const,
                          onSelect: () => {
                              const url = `/assignments/${assignment.id}/locks`;

                              if (isLocked) {
                                  router.delete(url, { ...options, data: chosen });
                              } else {
                                  router.put(url, chosen, options);
                              }
                          },
                      },
                  ]
                : []),
        ];
    };

    const student: Column<QueueRow> = {
        key: 'student',
        header: t('assignments.queue.student'),
        cell: ({ name, initials, studentNumber, url }) => (
            <span className="k-student">
                <Avatar name={name} initials={initials} size="sm" />
                <span>
                    <AppLink href={url}>
                        <bdi>{name}</bdi>
                    </AppLink>
                    {studentNumber === null ? null : (
                        <span className="k-student__number">
                            <Code>{studentNumber}</Code>
                        </span>
                    )}
                </span>
            </span>
        ),
    };
    const status: Column<QueueRow> = {
        key: 'status',
        header: t('assignments.queue.status'),
        cell: (row) => <GradingBadge status={row.status} isLate={row.lateBySeconds > 0} isResubmitted={row.isResubmitted} isLocked={row.isLocked} />,
    };
    const submitted: Column<QueueRow> = {
        key: 'submitted',
        header: t('assignments.queue.submitted'),
        cell: ({ submittedAt, lateBySeconds, extendedUntil, fileCount }) =>
            submittedAt === null && extendedUntil === null ? (
                '—'
            ) : (
                <span className="k-student__when">
                    {submittedAt === null ? '—' : deadline(submittedAt)}
                    {extendedUntil === null ? null : <span className="k-student__number">{t('assignments.extensions.until', { time: deadline(extendedUntil) })}</span>}
                    {lateBySeconds > 0 ? <span className="k-student__number">{late.lateBy(lateBySeconds)}</span> : null}
                    {fileCount > 0 ? <span className="k-student__number">{t.plural('assignments.queue.files', fileCount)}</span> : null}
                </span>
            ),
    };
    const grade = (max: number): Column<QueueRow> => ({
        key: 'grade',
        header: t('assignments.queue.grade_of', { max: number(max) }),
        cell: ({ studentId, name, points, finalPoints }) => {
            const value = typed[studentId] ?? (points === null ? '' : String(points));
            const problem = problems[`rows.${studentId}`] ?? (readPoints(value, max) === undefined ? t('assignments.points.range', { max: number(max) }) : undefined);

            return (
                <span className="k-quick">
                    {changes ? (
                        <input
                            className="k-input"
                            dir="ltr"
                            inputMode="decimal"
                            autoComplete="off"
                            aria-label={t('assignments.queue.grade_for', { name })}
                            aria-invalid={problem === undefined ? undefined : true}
                            value={value}
                            onChange={(event) => {
                                const next = event.target.value;
                                setTyped((current) => ({ ...current, [studentId]: next }));
                                setProblems({});
                            }}
                            onKeyDown={(event) => {
                                if (event.key === 'Enter' && canSave) {
                                    save();
                                }
                            }}
                        />
                    ) : (
                        <span>{points === null ? '—' : number(points)}</span>
                    )}
                    {finalPoints !== null && finalPoints !== points ? <span className="k-student__number">{t('assignments.queue.after_penalty', { points: number(finalPoints) })}</span> : null}
                    {problem === undefined ? null : (
                        <span className="k-field__error" role="alert">
                            {problem}
                        </span>
                    )}
                </span>
            );
        },
    });
    const actions: Column<QueueRow> = {
        key: 'actions',
        header: '',
        cell: (row) => {
            const items = actionsOf(row);

            return items.length === 0 ? null : <Menu label={t('assignments.queue.actions_for', { name: row.name })} items={items} />;
        },
    };
    const canSave = !saving && maxPoints !== null && changed.length > 0 && changed.every(({ studentId }) => readPoints(typed[studentId] ?? '', maxPoints) !== undefined);

    return (
        <CourseFrame
            course={course}
            title={assignment.title}
            meta={joinFacts([
                dueAt === null ? null : t('assignments.queue.due', { time: deadline(dueAt) }),
                maxPoints === null ? null : t.plural('ui.points', maxPoints),
                lateRules === null ? null : `${t('assignments.facts.late')}: ${late.rules(lateRules.steps)}`,
            ])}
            actions={
                <Row gap={2}>
                    {editUrl === null ? null : (
                        <ButtonLink icon="edit" href={editUrl} prefetch={false}>
                            {t('ui.edit')}
                        </ButtonLink>
                    )}
                    {canGrade && dueAt !== null ? (
                        <ButtonLink icon="clock" href={`/assignments/${assignment.id}/extensions`} prefetch={false}>
                            {t('assignments.extensions.title')}
                        </ButtonLink>
                    ) : null}
                    {rows.some(({ fileCount }) => fileCount > 0) ? (
                        <ButtonAnchor icon="download" href={listUrl(`${path}/download`, inGroup)}>
                            {t('assignments.queue.download_all')}
                        </ButtonAnchor>
                    ) : null}
                    {canGrade && counts.needsGrading > 0 ? (
                        <ButtonLink variant="primary" href={nextUrl} prefetch={false}>
                            {t('assignments.queue.grade_next')}
                        </ButtonLink>
                    ) : null}
                </Row>
            }
        >
            {general === undefined ? null : <Alert tone="danger" title={general} />}
            {gradesAreFinal ? <Alert icon="lock" title={t('assignments.points.locked')} /> : null}
            {canRelease && counts.notReleased > 0 ? (
                <Alert title={t.plural('assignments.release.waiting', counts.notReleased)}>
                    <Row between>
                        <span>{t('assignments.release.waiting_text')}</span>
                        <Button
                            size="sm"
                            onClick={() => {
                                setReleasing(true);
                            }}
                        >
                            {t.plural('assignments.release.action', counts.notReleased)}
                        </Button>
                    </Row>
                </Alert>
            ) : null}
            <FilterChips
                label={t('assignments.queue.status')}
                value={filter.filter}
                options={[
                    { value: 'all', label: `${t('assignments.queue.all')} · ${number(counts.all)}` },
                    { value: 'needs_grading', label: `${t('assignments.queue.needs_grading')} · ${number(counts.needsGrading)}` },
                    { value: 'late', label: `${t('status.late')} · ${number(counts.late)}` },
                    { value: 'graded', label: `${t('assignments.queue.graded')} · ${number(counts.graded)}` },
                    { value: 'not_released', label: `${t('assignments.queue.not_released')} · ${number(counts.notReleased)}` },
                    { value: 'not_submitted', label: `${t('assignments.queue.not_submitted')} · ${number(counts.notSubmitted)}` },
                ]}
                onChange={(value) => {
                    show({ filter: value });
                }}
            />
            <Form
                onSubmit={() => {
                    show({ search: search.trim() });
                }}
            >
                <div className="k-queue-filters">
                    <GroupSelect
                        picker={groups}
                        onChange={(group) => {
                            show({ group });
                        }}
                    />
                    <TextField
                        type="search"
                        label={t('assignments.queue.search')}
                        value={search}
                        onChange={(event) => {
                            setSearch(event.target.value);
                        }}
                    />
                    <Button type="submit" icon="search">
                        {t('ui.search')}
                    </Button>
                    <Select
                        label={t('assignments.queue.sort')}
                        value={filter.sort}
                        options={[
                            { value: 'name', label: t('assignments.queue.sort_name') },
                            { value: 'submitted', label: t('assignments.queue.sort_submitted') },
                        ]}
                        onChange={(event) => {
                            show({ sort: event.target.value === 'submitted' ? 'submitted' : 'name' });
                        }}
                    />
                </div>
            </Form>
            {rows.length === 0 ? (
                <EmptyState title={t('assignments.queue.empty')}>{t('assignments.queue.empty_text')}</EmptyState>
            ) : (
                <>
                    <DataTable
                        cards
                        caption={t('assignments.queue.title')}
                        rows={rows}
                        rowKey={({ studentId }) => studentId}
                        columns={[student, status, submitted, ...(maxPoints === null ? [] : [grade(maxPoints)]), ...(rows.some((row) => actionsOf(row).length > 0) ? [actions] : [])]}
                    />
                    {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(path, { ...filter, page }, usual)} /> : null}
                </>
            )}
            {changed.length > 0 ? (
                <div className="k-save-bar" role="region" aria-label={t('assignments.queue.save')}>
                    <span>{t.plural('assignments.queue.unsaved', changed.length)}</span>
                    <Row gap={2}>
                        <Button
                            variant="ghost"
                            onClick={() => {
                                setTyped({});
                                setProblems({});
                            }}
                        >
                            {t('assignments.queue.undo')}
                        </Button>
                        <Button variant="primary" disabled={!canSave} busyLabel={saving && t('ui.saving')} onClick={save}>
                            {t('assignments.queue.save')}
                        </Button>
                    </Row>
                </div>
            ) : null}
            <ConfirmDialog
                open={releasing}
                onClose={() => {
                    setReleasing(false);
                }}
                title={t.plural('assignments.release.confirm', counts.notReleased)}
                description={t('assignments.release.confirm_text')}
                confirmLabel={t.plural('assignments.release.action', counts.notReleased)}
                onConfirm={() => {
                    setReleasing(false);
                    router.post(`/assignments/${assignment.id}/releases`, inGroup, options);
                }}
            />
        </CourseFrame>
    );
}
