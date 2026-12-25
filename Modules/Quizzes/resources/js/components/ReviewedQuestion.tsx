import { useId, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, AnswerReview, Badge, Details, Prose, QuestionCard, ResultBadge, Stack } from '@/ui';

import type { ReviewQuestion } from './types';
import { useQuizT } from './words';

interface ReviewedQuestionProps {
    readonly reviewed: ReviewQuestion;
    /** Null in a list of one question from many students. */
    readonly total: number | null;
    /** Where a teacher marks the answer. */
    readonly children?: ReactNode;
}

/** A question of a finished attempt, with whatever this person may see of its result. */
export function ReviewedQuestion({ reviewed, total, children }: ReviewedQuestionProps): ReactNode {
    const t = useQuizT();
    const { number } = useFormat();
    const id = useId();
    const { question, answer, result, feedback, generalFeedback, comment, key, mark, maxMark, correction } = reviewed;

    const notes = [
        ...feedback.map((html, index) => ({ key: `answer-${index}`, label: t('quizzes.review.feedback'), value: <Prose html={html} /> })),
        ...(generalFeedback === null ? [] : [{ key: 'general', label: t('quizzes.review.explanation'), value: <Prose html={generalFeedback} /> }]),
        ...(comment === null ? [] : [{ key: 'comment', label: t('quizzes.review.comment'), value: <bdi className="k-answer__text">{comment}</bdi> }]),
        ...(key?.graderInfo === null || key === null ? [] : [{ key: 'grader', label: t('quizzes.review.for_graders'), value: <Prose html={key.graderInfo} /> }]),
    ];

    return (
        <QuestionCard
            number={reviewed.position}
            total={total}
            points={maxMark}
            stemId={id}
            stem={<Prose html={question.text} />}
            badge={
                <>
                    {mark === null || maxMark === null ? null : (
                        <Badge>
                            <bdi dir="ltr">{`${number(mark, 3)} / ${number(maxMark, 3)}`}</bdi>
                        </Badge>
                    )}
                    {result === null ? null : <ResultBadge result={result} />}
                </>
            }
        >
            <Stack gap={4}>
                {correction === null ? null : <Alert title={t(`quizzes.regrade.for_students.${correction}`)} />}
                <AnswerReview question={question} answer={answer} answerKey={key} />
                {notes.length === 0 ? null : <Details items={notes} />}
                {children}
            </Stack>
        </QuestionCard>
    );
}
