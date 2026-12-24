import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Button, Card, Code, Prose, Row, Stack, useToast } from '@/ui';

import { useLateWords } from './lateWords';
import type { Grade, Submission } from './types';
import { WorkFiles } from './WorkFiles';
import { useAssignmentT } from './words';

import './assignment.css';

/** "Submitted at …", with the receipt that proves it. */
export function Receipt({ submission }: { readonly submission: Submission }): ReactNode {
    const t = useAssignmentT();
    const { deadline } = useFormat();
    const late = useLateWords();
    const toast = useToast();
    const { submittedAt, receiptCode, lateBySeconds } = submission;

    if (submittedAt === null) {
        return null;
    }

    return (
        <Alert tone="success" title={t('assignments.work.submitted_at', { time: deadline(submittedAt) })}>
            {lateBySeconds > 0 ? <p>{late.lateBy(lateBySeconds)}</p> : null}
            {receiptCode === null ? null : (
                <Row gap={2}>
                    <span>{t('assignments.work.receipt')}</span>
                    <Code>{receiptCode}</Code>
                    <Button
                        size="sm"
                        variant="ghost"
                        icon="copy"
                        onClick={() => {
                            void navigator.clipboard.writeText(receiptCode).then(() => {
                                toast({ text: t('assignments.work.receipt_copied') });
                            });
                        }}
                    >
                        {t('assignments.work.receipt_copy')}
                    </Button>
                </Row>
            )}
        </Alert>
    );
}

/** What someone handed in, to read. */
export function WorkContent({ submission }: { readonly submission: Submission }): ReactNode {
    const t = useAssignmentT();

    return (
        <Stack gap={4}>
            {submission.files.length === 0 ? null : <WorkFiles files={submission.files} />}
            {submission.text === null || submission.text === '' ? null : (
                <div>
                    <Prose html={submission.text} />
                    <p className="k-words">{t.plural('assignments.work.words', submission.wordCount ?? 0)}</p>
                </div>
            )}
        </Stack>
    );
}

/** The grade and feedback a student has got back. */
export function OwnGrade({ grade, maxPoints }: { readonly grade: Grade; readonly maxPoints: number | null }): ReactNode {
    const t = useAssignmentT();
    const { date, number, percent } = useFormat();
    const late = useLateWords();
    const { finalPoints, penaltyPoints, points, lateBySeconds, feedback, files, gradedBy, releasedAt } = grade;

    return (
        <Card title={t(maxPoints === null ? 'assignments.grade.feedback' : 'assignments.grade.yours')}>
            <Stack gap={4}>
                {maxPoints === null || finalPoints === null ? null : (
                    <div>
                        <p className="k-grade">
                            <bdi dir="ltr">
                                <strong>{number(finalPoints)}</strong> / {number(maxPoints)}
                            </bdi>
                            <span className="k-grade__note">{percent(finalPoints / maxPoints)}</span>
                        </p>
                        {penaltyPoints > 0 && points !== null ? (
                            <p className="k-grade__note">
                                {t('assignments.grade.penalty', { late: late.lateBy(lateBySeconds), points: number(points), lost: `−${number(penaltyPoints)}` })}
                            </p>
                        ) : null}
                    </div>
                )}
                {feedback === null || feedback === '' ? null : <Prose html={feedback} />}
                {files.length === 0 ? null : <WorkFiles files={files} />}
                <p className="k-grade__note">{[gradedBy, releasedAt === null ? null : date(releasedAt)].filter((part) => part !== null).join(' · ')}</p>
            </Stack>
        </Card>
    );
}
