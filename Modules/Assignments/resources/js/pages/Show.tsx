import type { ReactNode } from 'react';

import { Alert, Badge, ButtonLink, Card, CourseFrame, Prose, Stack, type CourseHeader, type UploadedFile } from '@/ui';

import { AssignmentFacts } from '../components/AssignmentFacts';
import { OwnGrade, Receipt, WorkContent } from '../components/OwnWork';
import { QueueSummary } from '../components/QueueSummary';
import { SubmissionForm } from '../components/SubmissionForm';
import type { Assignment, Grade, QueueCounts, Submission } from '../components/types';
import { WorkFiles } from '../components/WorkFiles';
import { useAssignmentT } from '../components/words';

interface ShowProps {
    readonly course: CourseHeader;
    readonly assignment: Assignment;
    /** False until the opening time, when the teacher wants it so. */
    readonly showsInstructions: boolean;
    readonly instructions: string | null;
    readonly files: readonly UploadedFile[];
    readonly editUrl: string | null;
    /** Null for people who are not students of the course. */
    readonly own: {
        readonly submission: Submission | null;
        readonly grade: Grade | null;
        /** Why the work can't change now. Null when it can. */
        readonly refusal: string | null;
        readonly statement: string;
        readonly action: string;
    } | null;
    readonly grading: { readonly counts: QueueCounts; readonly url: string } | null;
}

export default function Show({ course, assignment, showsInstructions, instructions, files, editUrl, own, grading }: ShowProps): ReactNode {
    const t = useAssignmentT();
    const collects = assignment.acceptsFiles || assignment.acceptsText;
    const isSubmitted = own?.submission?.status === 'submitted';

    const grade = own?.grade ?? null;

    return (
        <CourseFrame
            course={course}
            title={assignment.title}
            meta={assignment.isVisible ? null : <Badge icon="lock">{t('ui.hidden')}</Badge>}
            actions={
                editUrl === null ? null : (
                    <ButtonLink icon="edit" href={editUrl} prefetch={false}>
                        {t('ui.edit')}
                    </ButtonLink>
                )
            }
        >
            {/* First, because a graded student came back for it. */}
            {grade === null ? null : <OwnGrade grade={grade} maxPoints={assignment.maxPoints} />}
            <AssignmentFacts assignment={assignment} isWaiting={own !== null && collects && !isSubmitted} />
            {showsInstructions ? null : (
                <Alert icon="lock" title={t('assignments.show.not_yet')}>
                    {t('assignments.show.not_yet_text')}
                </Alert>
            )}
            {instructions === null || instructions === '' ? null : <Prose html={instructions} />}
            {files.length === 0 ? null : <WorkFiles files={files} />}
            {grading === null ? null : <QueueSummary {...grading} />}
            {own === null || !collects ? null : <OwnWork assignment={assignment} own={own} />}
        </CourseFrame>
    );
}

function OwnWork({ assignment, own }: { readonly assignment: Assignment; readonly own: NonNullable<ShowProps['own']> }): ReactNode {
    const t = useAssignmentT();
    const { submission, refusal, statement, action } = own;
    const isSubmitted = submission?.status === 'submitted';
    const hasWork = submission !== null && submission.status !== 'new';

    return (
        <Stack gap={4}>
            {isSubmitted ? <Receipt submission={submission} /> : null}
            {submission?.status === 'reopened' && refusal === null ? (
                <Alert title={t('assignments.work.reopened')}>{t('assignments.work.reopened_text')}</Alert>
            ) : null}
            {refusal === null ? (
                <SubmissionForm assignment={assignment} submission={submission} statement={statement} action={action} />
            ) : (
                <>
                    {isSubmitted ? null : (
                        <Alert icon="lock" title={refusal}>
                            {hasWork ? t('assignments.work.not_submitted') : undefined}
                        </Alert>
                    )}
                    {hasWork ? (
                        <Card title={t('assignments.work.title')}>
                            <WorkContent submission={submission} />
                        </Card>
                    ) : null}
                </>
            )}
        </Stack>
    );
}
