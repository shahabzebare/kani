import type { ReactNode } from 'react';
import { useState } from 'react';

import { useFormat } from '@/i18n';
import { AppLink, Avatar, Badge, Card, Code, CourseFrame, EmptyState, FilterChips, Icon, IconLink, Row, Stack, type CourseHeader } from '@/ui';

import { FilePreview } from '../components/FilePreview';
import { GradeForm, type Penalty } from '../components/GradeForm';
import { GradingBadge } from '../components/GradingBadge';
import { useLateWords } from '../components/lateWords';
import { WorkContent } from '../components/OwnWork';
import type { Assignment, Grade, GradingStatus, Submission } from '../components/types';
import { useAssignmentT } from '../components/words';

import '../components/assignment.css';

interface GraderProps {
    readonly course: CourseHeader;
    readonly assignment: Assignment;
    readonly student: { readonly id: number; readonly name: string; readonly initials: string; readonly studentNumber: string | null };
    readonly status: GradingStatus;
    readonly submission: Submission | null;
    readonly grade: Grade | null;
    /** What a grade saved now would lose. */
    readonly penalty: Penalty;
    readonly isLocked: boolean;
    /** Set when a teacher replaced this grade in the gradebook. */
    readonly overridePoints: number | null;
    readonly canGrade: boolean;
    readonly releasesAtOnce: boolean;
    readonly notifies: boolean;
    readonly maxFileBytes: number;
    /** Null when the student isn't in the list that is open. */
    readonly position: number | null;
    readonly total: number;
    readonly previousUrl: string | null;
    readonly nextUrl: string | null;
    readonly queueUrl: string;
    readonly action: string;
}

export default function Grader(props: GraderProps): ReactNode {
    const { course, assignment, student, status, submission, grade, penalty, isLocked, position, total, previousUrl, nextUrl, queueUrl } = props;
    const t = useAssignmentT();
    const { deadline, number } = useFormat();
    const late = useLateWords();
    // Only phones choose. Wider screens show both.
    const [pane, setPane] = useState<'work' | 'grade'>('work');
    const hasWork = submission !== null && submission.status !== 'new';

    return (
        <CourseFrame
            course={course}
            title={student.name}
            meta={
                <Row gap={2}>
                    <AppLink href={queueUrl} prefetch={false}>
                        <bdi>{assignment.title}</bdi>
                    </AppLink>
                    {position === null ? null : <span>{t('assignments.grader.position', { position: number(position), total: number(total) })}</span>}
                </Row>
            }
            actions={
                <Row gap={2}>
                    {previousUrl === null ? null : <IconLink icon="chevron-back" label={t('assignments.grader.previous')} href={previousUrl} />}
                    {nextUrl === null ? null : <IconLink icon="chevron-forward" label={t('assignments.grader.next')} href={nextUrl} />}
                </Row>
            }
        >
            <div className="k-grader" data-pane={pane}>
                <div className="k-grader__switch">
                    <FilterChips
                        label={t('assignments.grader.show')}
                        value={pane}
                        options={[
                            { value: 'work', label: t('assignments.grader.work') },
                            { value: 'grade', label: t('assignments.grader.grade') },
                        ]}
                        onChange={setPane}
                    />
                </div>
                <div className="k-grader__work">
                    {hasWork ? (
                        <Card title={t('assignments.grader.work')}>
                            <Stack gap={4}>
                                {submission.status === 'submitted' ? null : (
                                    <p className="k-field__hint">
                                        <Icon name="info" size="sm" /> {t('assignments.grader.draft')}
                                    </p>
                                )}
                                <WorkContent submission={submission} />
                                <FilePreview files={submission.files} />
                            </Stack>
                        </Card>
                    ) : (
                        <EmptyState title={t('assignments.grader.nothing')}>{t('assignments.grader.nothing_text')}</EmptyState>
                    )}
                </div>
                <div className="k-grader__grade">
                    <Card title={t('assignments.grader.grade')}>
                        <Stack gap={4}>
                            <span className="k-student">
                                <Avatar name={student.name} initials={student.initials} />
                                <span>
                                    <bdi>{student.name}</bdi>
                                    {student.studentNumber === null ? null : (
                                        <span className="k-student__number">
                                            <Code>{student.studentNumber}</Code>
                                        </span>
                                    )}
                                </span>
                            </span>
                            <GradingBadge status={status} isLate={penalty.lateBySeconds > 0} isLocked={isLocked} />
                            {assignment.isExtended && assignment.dueAt !== null ? (
                                <Badge tone="info" icon="clock">
                                    {t('assignments.extensions.until', { time: deadline(assignment.dueAt) })}
                                </Badge>
                            ) : null}
                            {submission?.submittedAt === null || submission === null ? null : (
                                <p className="k-grade__note">
                                    {t('assignments.work.submitted_at', { time: deadline(submission.submittedAt) })}
                                    {penalty.lateBySeconds > 0 ? ` · ${late.lateBy(penalty.lateBySeconds)}` : null}
                                </p>
                            )}
                            {/* A new form for each student and each saved version, so that nothing typed for one person reaches the next. */}
                            <GradeForm key={`${student.id}-${grade?.version ?? 0}`} {...props} hasNext={nextUrl !== null} />
                        </Stack>
                    </Card>
                </div>
            </div>
        </CourseFrame>
    );
}
