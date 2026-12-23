import { useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Button, Checkbox, Details, EditorField, Form, Prose, Stack, TextField, UploadField, useUploads } from '@/ui';

import { readPoints } from '../readPoints';
import { useLateWords } from './lateWords';
import type { Assignment, Grade } from './types';
import { WorkFiles } from './WorkFiles';
import { useAssignmentT } from './words';

import './assignment.css';

/** Penalty on the server. */
export interface Penalty {
    readonly lateBySeconds: number;
    readonly percent: number;
    /** Points lost, whatever the grade. */
    readonly points: number;
}

interface GradeFormProps {
    readonly assignment: Assignment;
    readonly grade: Grade | null;
    readonly penalty: Penalty;
    readonly overridePoints: number | null;
    readonly canGrade: boolean;
    readonly releasesAtOnce: boolean;
    readonly notifies: boolean;
    readonly hasNext: boolean;
    /** The largest file that may go back to the student. */
    readonly maxFileBytes: number;
    readonly action: string;
}

export function GradeForm({ assignment, grade, penalty, overridePoints, canGrade, releasesAtOnce, notifies, hasNext, maxFileBytes, action }: GradeFormProps): ReactNode {
    const t = useAssignmentT();
    const { number } = useFormat();
    const late = useLateWords();
    const uploads = useUploads({ initial: grade?.files ?? [], multiple: true });
    const points = grade?.points ?? null;
    const form = useForm({ points: points === null ? '' : String(points), feedback: grade?.feedback ?? '', notify: notifies, version: 0, fileIds: [] as readonly string[], next: false });
    const [going, setGoing] = useState<'stay' | 'next'>('stay');

    const { maxPoints, gradesAreFinal } = assignment;
    const read = maxPoints === null ? null : readPoints(form.data.points, maxPoints);
    const problem = read === undefined && maxPoints !== null ? t('assignments.points.range', { max: number(maxPoints) }) : form.errors.points;

    if (!canGrade || gradesAreFinal) {
        return (
            <Stack gap={4}>
                {gradesAreFinal ? <Alert icon="lock" title={t('assignments.points.locked')} /> : null}
                {maxPoints === null ? null : (
                    <Details items={[{ key: 'grade', label: t('assignments.grader.grade'), value: grade === null || grade.finalPoints === null ? '—' : <bdi dir="ltr">{`${number(grade.finalPoints)} / ${number(maxPoints)}`}</bdi> }]} />
                )}
                {grade === null || grade.feedback === null ? null : <Prose html={grade.feedback} />}
                {grade === null || grade.files.length === 0 ? null : <WorkFiles files={grade.files} />}
            </Stack>
        );
    }

    const save = (next: boolean): void => {
        setGoing(next ? 'next' : 'stay');
        form.transform((data) => ({ ...data, next, version: grade?.version ?? 0, fileIds: uploads.files.map(({ id }) => id) }));
        form.put(action, { preserveScroll: !next });
    };
    const blocked = uploads.busy || read === undefined || form.processing;

    return (
        <Form
            onSubmit={() => {
                save(hasNext);
            }}
        >
            {overridePoints === null ? null : (
                <Alert title={t('assignments.grader.override', { points: number(overridePoints) })}>{t('assignments.grader.override_text')}</Alert>
            )}
            {maxPoints === null ? null : (
                <TextField
                    label={t('assignments.queue.grade_of', { max: number(maxPoints) })}
                    dir="ltr"
                    inputMode="decimal"
                    autoComplete="off"
                    value={form.data.points}
                    error={problem}
                    onChange={(event) => {
                        form.setData('points', event.target.value);
                    }}
                />
            )}
            {maxPoints !== null && penalty.points > 0 ? (
                <p className="k-penalty">
                    {t('assignments.grader.penalty', { late: late.lateBy(penalty.lateBySeconds), percent: `−${number(penalty.percent)}%`, points: number(penalty.points) })}
                    {typeof read === 'number' ? (
                        <strong>{t('assignments.grader.result', { points: number(Math.max(0, read - penalty.points)), max: number(maxPoints) })}</strong>
                    ) : null}
                </p>
            ) : null}
            <EditorField
                label={t('assignments.grade.feedback')}
                value={form.data.feedback}
                error={form.errors.feedback}
                onChange={(html) => {
                    form.setData('feedback', html);
                }}
            />
            <details className="k-feedback-files" open={uploads.items.length > 0 || form.errors.fileIds !== undefined}>
                <summary>{t('assignments.grader.files')}</summary>
                <UploadField multiple uploads={uploads} maxBytes={maxFileBytes} error={form.errors.fileIds} />
            </details>
            <Checkbox
                label={t('assignments.grader.notify')}
                hint={releasesAtOnce ? undefined : t('assignments.grader.notify_later')}
                checked={form.data.notify}
                onChange={(event) => {
                    form.setData('notify', event.target.checked);
                }}
            />
            <div className="k-grader__save">
                <Button
                    type={hasNext ? 'button' : 'submit'}
                    variant={hasNext ? 'secondary' : 'primary'}
                    disabled={blocked}
                    busyLabel={form.processing && going === 'stay' && t('ui.saving')}
                    {...(hasNext
                        ? {
                              onClick: () => {
                                  save(false);
                              },
                          }
                        : {})}
                >
                    {t('ui.save')}
                </Button>
                {hasNext ? (
                    <Button type="submit" variant="primary" disabled={blocked} busyLabel={form.processing && going === 'next' && t('ui.saving')}>
                        {t('assignments.grader.save_next')}
                    </Button>
                ) : null}
            </div>
        </Form>
    );
}
