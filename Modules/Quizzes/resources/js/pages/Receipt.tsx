import { Head } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, ButtonLink, Card, Code, Details, Narrow, PageHeader, Stack } from '@/ui';

import { ReviewedQuestion } from '../components/ReviewedQuestion';
import type { AttemptRow, ReviewPreset, ReviewQuestion } from '../components/types';
import { useQuizT } from '../components/words';

import '../components/exam.css';

interface ReceiptProps {
    readonly title: string;
    readonly quizId: number;
    readonly isPreview: boolean;
    readonly attempt: AttemptRow;
    readonly maxPoints: number | null;
    readonly review: ReviewPreset;
    readonly closesAt: string | null;
    readonly answered: number;
    readonly total: number;
    readonly questions: readonly ReviewQuestion[];
}

/** The proof that an attempt has arrived, and later its result. */
export default function Receipt({ title, quizId, isPreview, attempt, maxPoints, review, closesAt, answered, total, questions }: ReceiptProps): ReactNode {
    const t = useQuizT();
    const { deadline, number } = useFormat();
    const [openedAt] = useState(() => Date.now());
    const isLater = attempt.points === null && (review === 'exam' || review === 'marks_after_close') && closesAt !== null && Date.parse(closesAt) > openedAt;

    return (
        <Stack>
            <Head title={title} />
            <PageHeader title={title} />
            <Narrow>
                <Stack>
                    <Alert tone="success" title={t(isPreview ? 'quizzes.receipt.preview' : `quizzes.receipt.by_${attempt.submittedBy ?? 'student'}`)}>
                        {isPreview ? t('quizzes.receipt.preview_text') : t('quizzes.receipt.text')}
                    </Alert>
                    <Card title={t('quizzes.receipt.title')}>
                        <Details
                            items={[
                                { key: 'code', label: t('quizzes.receipt.code'), value: <Code>{attempt.receipt ?? ''}</Code> },
                                { key: 'at', label: t('quizzes.submitted_at'), value: deadline(attempt.submittedAt ?? attempt.startedAt) },
                                { key: 'answered', label: t('quizzes.receipt.answered'), value: t('quizzes.receipt.answered_of', { number: answered, total }) },
                                ...(attempt.points === null || maxPoints === null
                                    ? []
                                    : [{ key: 'points', label: t('quizzes.facts.points'), value: <bdi dir="ltr">{`${number(attempt.points, 2)} / ${number(maxPoints, 3)}`}</bdi> }]),
                            ]}
                        />
                    </Card>
                    {isLater ? <Alert title={t('quizzes.receipt.later', { date: deadline(closesAt) })} /> : null}
                    <ButtonLink href={`/quizzes/${quizId}`} prefetch={false}>
                        {t('quizzes.receipt.back')}
                    </ButtonLink>
                </Stack>
            </Narrow>
            {questions.map((question) => (
                <ReviewedQuestion key={question.position} reviewed={question} total={questions.length} />
            ))}
        </Stack>
    );
}
