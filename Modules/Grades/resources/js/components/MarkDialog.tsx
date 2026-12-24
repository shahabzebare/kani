import { useEffect, useState, type ReactNode } from 'react';

import { joinFacts, useFormat } from '@/i18n';
import { Alert, AppLink, Button, Checkbox, Details, Dialog, Form, Loading, Skeleton, Stack, TextArea, TextField, type IconName } from '@/ui';

import { Flags, markText } from './flags';
import { Fraction } from './Fraction';
import { HistoryList } from './HistoryList';
import { has, send } from './request';
import type { EntryDetails, GradebookRow } from './types';
import { gradesUrl, listUrl, partUrl } from './urls';
import { useGradesT, type GradesKey } from './words';

import './gradebook.css';

type Action = 'mark' | 'override' | 'clear_override' | 'exclude' | 'include' | 'withhold' | 'unwithhold' | 'mark_absent' | 'clear_absent' | 'feedback';

/** The words of each action. Those with a reason ask for it: the history shows why a mark counts differently. */
const actions = {
    mark: { label: 'grades.action.mark', icon: 'edit', asksReason: false },
    override: { label: 'grades.action.override', icon: 'edit', asksReason: true },
    clear_override: { label: 'grades.action.clear_override', icon: 'arrow-back', asksReason: true },
    exclude: { label: 'grades.action.exclude', icon: 'close', asksReason: true },
    include: { label: 'grades.action.include', icon: 'check', asksReason: true },
    withhold: { label: 'grades.action.withhold', icon: 'lock', asksReason: true },
    unwithhold: { label: 'grades.action.unwithhold', icon: 'check', asksReason: false },
    mark_absent: { label: 'grades.action.mark_absent', icon: 'flag', asksReason: false },
    clear_absent: { label: 'grades.action.clear_absent', icon: 'check', asksReason: false },
    feedback: { label: 'grades.action.feedback', icon: 'message', asksReason: false },
} as const satisfies Record<Action, { readonly label: GradesKey; readonly icon: IconName; readonly asksReason: boolean }>;

const notes: Partial<Record<Action, GradesKey>> = {
    clear_override: 'grades.action.clear_override_text',
    exclude: 'grades.action.exclude_text',
    include: 'grades.action.include_text',
    withhold: 'grades.action.withhold_text',
    unwithhold: 'grades.action.unwithhold_text',
    mark_absent: 'grades.action.mark_absent_text',
    clear_absent: 'grades.action.clear_absent_text',
};

export interface OpenMark {
    readonly student: Pick<GradebookRow, 'id' | 'name'>;
    readonly column: { readonly id: number; readonly title: string; readonly maxPoints: string };
}

type MarkDialogProps = OpenMark & {
    readonly courseId: number;
    readonly canEdit: boolean;
    readonly onClose: () => void;
    readonly onChanged: (rows: readonly GradebookRow[]) => void;
};

function isDetails(body: unknown): body is EntryDetails {
    return has(body, 'cell', 'isManual', 'history');
}

interface Changed {
    readonly rows: readonly GradebookRow[];
    readonly errors?: Readonly<Record<string, string>>;
    readonly conflicts?: readonly number[];
}

function isChanged(body: unknown): body is Changed {
    return has(body, 'rows') && Array.isArray(body.rows);
}

/** What a teacher can do with this mark now. */
function possible({ cell, isManual, isLocked }: EntryDetails): readonly Action[] {
    const is = (flag: EntryDetails['cell']['flags'][number]): boolean => cell.flags.includes(flag);
    const onlyOpen: readonly Action[] = [
        isManual ? 'mark' : 'override',
        ...(is('override') ? (['clear_override'] as const) : []),
        is('absent') ? 'clear_absent' : 'mark_absent',
        is('excluded') ? 'include' : 'exclude',
    ];

    return [...(isLocked ? [] : onlyOpen), is('withheld') ? 'unwithhold' : 'withhold', 'feedback'];
}

/** Everything about one mark, and what can be changed about it. */
export function MarkDialog({ courseId, student, column, canEdit, onClose, onChanged }: MarkDialogProps): ReactNode {
    const t = useGradesT();
    const { deadline } = useFormat();
    const url = partUrl(courseId, { type: 'item', id: column.id }, `/students/${student.id}`);
    const [details, setDetails] = useState<EntryDetails | 'failed' | null>(null);
    const [action, setAction] = useState<Action | null>(null);

    useEffect(() => {
        let isOpen = true;

        void send('get', url, undefined, isDetails).then((answer) => {
            if (isOpen) {
                setDetails(answer.ok ? answer.body : 'failed');
            }
        });

        return () => {
            isOpen = false;
        };
    }, [url]);

    if (action !== null && details !== null && details !== 'failed') {
        return (
            <ActionDialog
                {...{ courseId, student, column, action, details, url, onChanged }}
                onBack={() => {
                    setAction(null);
                }}
                onClose={onClose}
            />
        );
    }

    return (
        <Dialog open onClose={onClose} title={student.name} description={column.title} actions={<Button onClick={onClose}>{t('ui.close')}</Button>}>
            {details === null ? <Loading label={t('grades.loading')}><Skeleton height={120} /></Loading> : null}
            {details === 'failed' ? <Alert tone="danger" title={t('grades.load_failed')} /> : null}
            {details === null || details === 'failed' ? null : (
                <Stack gap={4}>
                    <span className="k-report__mark">
                        <Flags flags={details.cell.flags} />
                        <Fraction points={markText(details.cell)} max={column.maxPoints} />
                    </span>
                    <Details
                        items={[
                            { key: 'activity', label: t('grades.from_activity'), value: details.activityPoints },
                            { key: 'override', label: t('grades.flag.override'), value: details.overrideReason },
                            {
                                key: 'by',
                                label: t('grades.changed_by'),
                                value: details.overriddenAt === null ? null : joinFacts([details.overriddenBy, deadline(details.overriddenAt)]),
                            },
                            { key: 'excluded', label: t('grades.flag.excluded'), value: details.excludedReason },
                            { key: 'withheld', label: t('grades.flag.withheld'), value: details.withheldReason },
                            { key: 'feedback', label: t('grades.feedback'), value: details.feedback },
                        ].filter(({ value }) => value !== null)}
                    />
                    {details.cell.flags.includes('activity_changed') ? (
                        <Alert tone="warning" title={t('grades.flag.activity_changed')}>
                            {t('grades.activity_changed_text')}
                        </Alert>
                    ) : null}
                    {canEdit && details.isLocked ? <Alert icon="lock" title={t('grades.error.column_locked')} /> : null}
                    {canEdit ? (
                        <div className="k-actions">
                            {possible(details).map((key) => (
                                <Button
                                    key={key}
                                    size="sm"
                                    icon={actions[key].icon}
                                    onClick={() => {
                                        setAction(key);
                                    }}
                                >
                                    {t(actions[key].label)}
                                </Button>
                            ))}
                        </div>
                    ) : null}
                    {details.history.length === 0 ? null : (
                        <>
                            <h3>{t('grades.history.title')}</h3>
                            <HistoryList isOneMark lines={details.history} />
                            <AppLink href={listUrl(gradesUrl(courseId, '/history'), { student: student.id, column: column.id })}>{t('grades.history.all')}</AppLink>
                        </>
                    )}
                </Stack>
            )}
        </Dialog>
    );
}

type ActionDialogProps = Omit<MarkDialogProps, 'canEdit'> & {
    readonly action: Action;
    readonly details: EntryDetails;
    readonly url: string;
    readonly onBack: () => void;
};

function ActionDialog({ courseId, student, column, action, details, url, onBack, onClose, onChanged }: ActionDialogProps): ReactNode {
    const t = useGradesT();
    const [points, setPoints] = useState(details.cell.points ?? '');
    const [reason, setReason] = useState('');
    const [isReasonVisible, setReasonVisible] = useState(false);
    const [feedback, setFeedback] = useState(details.feedback ?? '');
    const [errors, setErrors] = useState<Readonly<Record<string, string>>>({});
    const [isSaving, setSaving] = useState(false);
    const { label, asksReason } = actions[action];
    const note = notes[action];
    const { version } = details.cell;
    const typesPoints = action === 'mark' || action === 'override';
    // Everything that has no field of its own.
    const problem = errors['version'] ?? errors['action'] ?? errors['marks'];

    const submit = async (): Promise<void> => {
        setSaving(true);
        const answer = await (action === 'mark'
            ? send('put', partUrl(courseId, { type: 'item', id: column.id }, '/marks'), { marks: [{ userId: student.id, points, version }] }, isChanged)
            : send(
                  'put',
                  url,
                  {
                      action,
                      version,
                      ...(typesPoints ? { points } : {}),
                      ...(asksReason ? { reason, isReasonVisible } : {}),
                      ...(action === 'feedback' ? { feedback } : {}),
                  },
                  isChanged,
              ));
        setSaving(false);

        if (!answer.ok) {
            setErrors(Object.keys(answer.errors).length === 0 ? { action: t('grades.marks.not_saved') } : answer.errors);

            return;
        }

        const refused = answer.body.errors?.[student.id];

        if (refused !== undefined) {
            setErrors({ points: refused });
        } else if (answer.body.conflicts?.includes(student.id) === true) {
            setErrors({ version: t('grades.error.changed_meanwhile') });
        } else {
            onChanged(answer.body.rows);
            onClose();
        }
    };
    const start = (): void => {
        void submit();
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={t(label)}
            description={`${student.name} · ${column.title}`}
            actions={
                <>
                    <Button onClick={onBack}>{t('grades.back')}</Button>
                    <Button variant="primary" busyLabel={isSaving && t('ui.saving')} onClick={start}>
                        {t('ui.save')}
                    </Button>
                </>
            }
        >
            <Form onSubmit={start}>
                {problem === undefined ? null : <Alert tone="danger" title={problem} />}
                {note === undefined ? null : <p>{t(note)}</p>}
                {typesPoints ? (
                    <TextField
                        label={t('grades.mark_out_of', { max: column.maxPoints })}
                        inputMode="decimal"
                        autoComplete="off"
                        dir="ltr"
                        value={points}
                        error={errors['points']}
                        onChange={(event) => {
                            setPoints(event.target.value);
                        }}
                    />
                ) : null}
                {asksReason ? (
                    <TextField
                        wide
                        label={t('grades.reason')}
                        hint={t('grades.reason_hint')}
                        maxLength={500}
                        value={reason}
                        error={errors['reason']}
                        onChange={(event) => {
                            setReason(event.target.value);
                        }}
                    />
                ) : null}
                {action === 'exclude' ? (
                    <Checkbox
                        label={t('grades.reason_visible')}
                        checked={isReasonVisible}
                        onChange={(event) => {
                            setReasonVisible(event.target.checked);
                        }}
                    />
                ) : null}
                {action === 'feedback' ? (
                    <TextArea
                        wide
                        label={t('grades.feedback')}
                        hint={t('grades.feedback_hint')}
                        maxLength={5000}
                        value={feedback}
                        error={errors['feedback']}
                        onChange={(event) => {
                            setFeedback(event.target.value);
                        }}
                    />
                ) : null}
            </Form>
        </Dialog>
    );
}
