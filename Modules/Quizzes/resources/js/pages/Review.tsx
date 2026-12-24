import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, AnswerReview, Badge, Button, ButtonLink, Card, Code, ConfirmDialog, CourseFrame, Details, Row, Stack, type Answer } from '@/ui';

import { stateTones } from '../components/attemptWords';
import { MarkForm } from '../components/MarkForm';
import { ReviewedQuestion } from '../components/ReviewedQuestion';
import type { AttemptRow, QuizPageProps, ReviewQuestion } from '../components/types';
import { useQuizT } from '../components/words';

/** LateAnswerData on the server. */
interface LateAnswer {
    readonly id: number;
    readonly position: number;
    readonly receivedAt: string;
    readonly answer: Answer;
    readonly decision: 'pending' | 'accepted' | 'rejected';
}

interface AttemptEvent {
    readonly kind: 'started' | 'opened' | 'submitted';
    readonly at: string;
    readonly ip: string | null;
}

type ReviewProps = QuizPageProps & {
    readonly student: string;
    readonly attempt: AttemptRow;
    readonly maxPoints: number | null;
    readonly questions: readonly ReviewQuestion[];
    readonly late: readonly LateAnswer[];
    readonly events: readonly AttemptEvent[];
    readonly canGrade: boolean;
};

export default function Review({ course, item, student, attempt, maxPoints, questions, late, events, canGrade }: ReviewProps): ReactNode {
    const t = useQuizT();
    const { deadline, number } = useFormat();
    const [asking, setAsking] = useState(false);
    const waiting = late.filter(({ decision }) => decision === 'pending');

    return (
        <CourseFrame
            course={course}
            title={student}
            meta={
                <>
                    <span>{item.title}</span>
                    <Badge tone={stateTones[attempt.state]}>{t(`quizzes.state.${attempt.state}`)}</Badge>
                </>
            }
            actions={
                <Row>
                    <ButtonLink href={`/quizzes/${item.id}/results`} prefetch={false}>
                        {t('quizzes.results.title')}
                    </ButtonLink>
                    {canGrade && attempt.state === 'in_progress' ? (
                        <Button
                            onClick={() => {
                                setAsking(true);
                            }}
                        >
                            {t('quizzes.review.hand_in')}
                        </Button>
                    ) : null}
                </Row>
            }
        >
            <Card title={t('quizzes.attempt_number', { number: attempt.number })}>
                <Details
                    items={[
                        ...(attempt.points === null || maxPoints === null
                            ? []
                            : [{ key: 'points', label: t('quizzes.facts.points'), value: <bdi dir="ltr">{`${number(attempt.points, 2)} / ${number(maxPoints, 3)}`}</bdi> }]),
                        ...(attempt.receipt === null ? [] : [{ key: 'code', label: t('quizzes.receipt.code'), value: <Code>{attempt.receipt}</Code> }]),
                        ...(attempt.submittedBy === null ? [] : [{ key: 'by', label: t('quizzes.review.handed_in'), value: t(`quizzes.by.${attempt.submittedBy}`) }]),
                        ...events.map((event, index) => ({
                            key: `event-${index}`,
                            label: t(`quizzes.event.${event.kind}`),
                            value: (
                                <Row gap={2}>
                                    <span>{deadline(event.at)}</span>
                                    {event.ip === null ? null : <Code>{event.ip}</Code>}
                                </Row>
                            ),
                        })),
                    ]}
                />
            </Card>
            {waiting.length === 0 ? null : <Alert tone="warning" title={t.plural('quizzes.late.title', waiting.length)}>{t('quizzes.late.text')}</Alert>}
            {attempt.submittedAt === null ? <Alert title={t('quizzes.review.running')} /> : null}
            {questions.map((reviewed) => (
                <ReviewedQuestion key={reviewed.position} reviewed={reviewed} total={questions.length}>
                    {late
                        .filter(({ position }) => position === reviewed.position)
                        .map((answer) => (
                            <Late key={answer.id} late={answer} reviewed={reviewed} canGrade={canGrade} />
                        ))}
                    {canGrade ? <MarkForm key={reviewed.revision} attemptId={attempt.id} reviewed={reviewed} /> : null}
                </ReviewedQuestion>
            ))}
            <ConfirmDialog
                open={asking}
                title={t('quizzes.review.hand_in_title', { name: student })}
                description={t('quizzes.review.hand_in_text')}
                confirmLabel={t('quizzes.review.hand_in')}
                onClose={() => {
                    setAsking(false);
                }}
                onConfirm={() => {
                    setAsking(false);
                    router.post(`/attempts/${attempt.id}/submit`);
                }}
            />
        </CourseFrame>
    );
}

interface LateProps {
    readonly late: LateAnswer;
    readonly reviewed: ReviewQuestion;
    readonly canGrade: boolean;
}

function Late({ late: { id, answer, receivedAt, decision }, reviewed, canGrade }: LateProps): ReactNode {
    const t = useQuizT();
    const { deadline } = useFormat();
    const decide = (accept: boolean): void => {
        router.put(`/late-answers/${id}`, { accept }, { preserveScroll: true });
    };

    return (
        <div className="k-marking">
            <Stack gap={3}>
                <Row gap={2}>
                    <Badge tone="warning" icon="clock">
                        {t(`quizzes.late.${decision}`)}
                    </Badge>
                    <span className="k-field__hint">{t('quizzes.late.received', { date: deadline(receivedAt) })}</span>
                </Row>
                <AnswerReview question={reviewed.question} answer={answer} />
                {canGrade && decision === 'pending' ? (
                    <Row>
                        <Button
                            onClick={() => {
                                decide(true);
                            }}
                        >
                            {t('quizzes.late.accept')}
                        </Button>
                        <Button
                            variant="ghost"
                            onClick={() => {
                                decide(false);
                            }}
                        >
                            {t('quizzes.late.reject')}
                        </Button>
                    </Row>
                ) : null}
            </Stack>
        </div>
    );
}
