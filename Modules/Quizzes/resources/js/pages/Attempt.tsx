import { router } from '@inertiajs/react';
import { useEffect, useId, useState, type ReactNode } from 'react';

import { focusLayout, FocusBar } from '@/shell';
import { Alert, AnswerInput, Badge, Button, Card, Columns, ConfirmDialog, Dialog, Loading, Prose, QuestionCard, QuestionMap, QuizTimer, Row, SaveStatus, Skeleton, Stack, useToast } from '@/ui';

import { useQuizT } from '../components/words';
import type { ExamSession, ExamState } from '../exam/session';
import type { AttemptPage, PaperQuestion } from '../exam/types';
import { useExam } from '../exam/useExam';

import '../components/exam.css';

interface AttemptProps {
    readonly title: string;
    readonly quizId: number;
    readonly attempt: AttemptPage;
}

export default function Attempt({ attempt, ...props }: AttemptProps): ReactNode {
    return <Exam key={attempt.token} attempt={attempt} {...props} />;
}

Attempt.layout = focusLayout;

function Exam({ title, attempt }: AttemptProps): ReactNode {
    const t = useQuizT();
    const toast = useToast();
    const [state, session] = useExam(attempt);
    const [asking, setAsking] = useState<'submit' | 'next' | null>(null);
    const address = `/attempts/${attempt.id}`;
    const isDone = state.status === 'submitted';
    const isEnding = isDone || state.status === 'submitting';
    const { places } = attempt;
    const lastPage = Math.max(...places.map(({ page }) => page));
    const shown = state.questions.filter(({ page }) => page === state.page);
    const unanswered = places.filter(({ position }) => (state.answers[position] ?? null) === null).length;

    useEffect(() => {
        if (isDone) {
            router.visit(address, { replace: true });
        }
    }, [address, isDone]);

    const goTo = (page: number): void => {
        session.goTo(page);
        scrollTo({ top: 0 });
    };

    return (
        <div className="k-exam">
            <FocusBar
                title={title}
                end={
                    <Row>
                        {attempt.isPreview ? <Badge>{t('quizzes.preview')}</Badge> : null}
                        <SavedText state={state} />
                        {state.clock.deadline === 0 ? null : (
                            <QuizTimer
                                {...state.clock}
                                onWarning={(minutes) => {
                                    toast({ text: t.plural('ui.minutes_left', minutes) });
                                }}
                                onExpire={() => {
                                    session.submit('timer');
                                }}
                            />
                        )}
                    </Row>
                }
            />
            {isEnding ? (
                <Ending state={state} />
            ) : (
                <Columns
                    side={
                        <Card title={t('quizzes.attempt.overview')}>
                            <Stack gap={4}>
                                {attempt.isSequential ? (
                                    <p>{t('quizzes.attempt.page_of', { page: state.page, total: lastPage })}</p>
                                ) : (
                                    <QuestionMap
                                        current={shown[0]?.position ?? 1}
                                        questions={places.map(({ position }) => ({ answered: (state.answers[position] ?? null) !== null, flagged: state.flags.has(position) }))}
                                        onSelect={(position) => {
                                            goTo(places[position - 1]?.page ?? 1);
                                        }}
                                    />
                                )}
                                <Button
                                    onClick={() => {
                                        setAsking('submit');
                                    }}
                                >
                                    {t('quizzes.attempt.submit')}
                                </Button>
                            </Stack>
                        </Card>
                    }
                >
                    <Trouble state={state} />
                    {shown.map((question) => (
                        <Question key={question.position} question={question} total={places.length} state={state} session={session} />
                    ))}
                    <Row between>
                        {attempt.isSequential || state.page === 1 ? (
                            <span />
                        ) : (
                            <Button
                                onClick={() => {
                                    goTo(state.page - 1);
                                }}
                            >
                                {t('quizzes.attempt.previous')}
                            </Button>
                        )}
                        <Button
                            variant="primary"
                            busyLabel={state.isMoving && t('quizzes.attempt.loading')}
                            onClick={() => {
                                if (state.page >= lastPage) {
                                    setAsking('submit');
                                } else if (attempt.isSequential) {
                                    setAsking('next');
                                } else {
                                    goTo(state.page + 1);
                                }
                            }}
                        >
                            {state.page >= lastPage ? t('quizzes.attempt.submit') : t('quizzes.attempt.next')}
                        </Button>
                    </Row>
                </Columns>
            )}
            <ConfirmDialog
                open={asking === 'submit' && !isEnding}
                title={t('quizzes.attempt.submit_title')}
                description={unanswered === 0 ? t('quizzes.attempt.submit_text') : t.plural('quizzes.attempt.unanswered', unanswered)}
                confirmLabel={t('quizzes.attempt.submit')}
                cancelLabel={t('quizzes.attempt.go_on')}
                onClose={() => {
                    setAsking(null);
                }}
                onConfirm={() => {
                    setAsking(null);
                    session.submit('student');
                }}
            />
            <ConfirmDialog
                open={asking === 'next' && !isEnding}
                title={t('quizzes.attempt.next_title')}
                description={t('quizzes.attempt.next_text')}
                confirmLabel={t('quizzes.attempt.next')}
                onClose={() => {
                    setAsking(null);
                }}
                onConfirm={() => {
                    setAsking(null);
                    goTo(state.page + 1);
                }}
            />
            <Dialog
                open={state.status === 'stale'}
                title={t('quizzes.attempt.elsewhere_title')}
                description={t('quizzes.attempt.elsewhere_text')}
                onClose={() => undefined}
                actions={
                    <Button
                        variant="primary"
                        onClick={() => {
                            router.visit(address, { replace: true });
                        }}
                    >
                        {t('quizzes.attempt.continue_here')}
                    </Button>
                }
            />
        </div>
    );
}

interface QuestionProps {
    readonly question: PaperQuestion;
    readonly total: number;
    readonly state: ExamState;
    readonly session: ExamSession;
}

function Question({ question: { position, maxMark, question }, total, state, session }: QuestionProps): ReactNode {
    const t = useQuizT();
    const id = useId();

    return (
        <div
            onBlur={() => {
                session.flush();
            }}
        >
            <QuestionCard
                number={position}
                total={total}
                points={maxMark}
                stemId={id}
                stem={<Prose html={question.text} />}
                flagged={state.flags.has(position)}
                onFlag={(isFlagged) => {
                    session.flag(position, isFlagged);
                }}
                footer={state.refused.includes(position) ? <Alert tone="danger" title={t('quizzes.attempt.refused')} /> : undefined}
            >
                <AnswerInput
                    question={question}
                    value={state.answers[position] ?? null}
                    labelledBy={id}
                    onChange={(answer) => {
                        session.answer(position, answer, question.options.length === 0);
                    }}
                />
            </QuestionCard>
        </div>
    );
}

/** Quiet while all is well. Problems get a message of their own below. */
function SavedText({ state: { status } }: { readonly state: ExamState }): ReactNode {
    const t = useQuizT();

    switch (status) {
        case 'saved':
            return <SaveStatus text={t('quizzes.attempt.saved')} />;
        case 'waiting':
        case 'saving':
            return <span className="k-saved">{t('ui.saving')}</span>;
        case 'offline':
        case 'outside':
            return <Badge tone="warning">{t('quizzes.attempt.not_sent')}</Badge>;
        case 'stale':
        case 'submitting':
        case 'submitted':
            return null;
    }
}

function Trouble({ state: { status } }: { readonly state: ExamState }): ReactNode {
    const t = useQuizT();

    if (status === 'offline') {
        return (
            <Alert tone="warning" icon="warning" title={t('quizzes.attempt.offline_title')}>
                {t('quizzes.attempt.offline_text')}
            </Alert>
        );
    }

    return status === 'outside' ? (
        <Alert tone="warning" icon="warning" title={t('quizzes.attempt.outside_title')}>
            {t('quizzes.attempt.outside_text')}
        </Alert>
    ) : null;
}

/** Nobody may close the page thinking it is over while the last answers are still on this device. */
function Ending({ state: { isRetrying } }: { readonly state: ExamState }): ReactNode {
    const t = useQuizT();

    return (
        <Stack>
            {isRetrying ? (
                <Alert tone="warning" icon="warning" title={t('quizzes.attempt.retry_title')}>
                    {t('quizzes.attempt.retry_text')}
                </Alert>
            ) : null}
            <Card title={t('quizzes.attempt.submitting')}>
                <Loading label={t('quizzes.attempt.submitting')}><Skeleton /></Loading>
            </Card>
        </Stack>
    );
}
