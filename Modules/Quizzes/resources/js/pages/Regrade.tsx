import { useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import {
    Alert,
    AppLink,
    Badge,
    Button,
    ButtonLink,
    Card,
    CourseFrame,
    DataTable,
    EmptyState,
    Form,
    Row,
    Select,
    Stack,
    TextArea,
    type Column,
    type QuestionKind,
} from '@/ui';

import { RegradeChanges } from '../components/RegradeChanges';
import type { Correction, QuizPageProps, Regrade as RegradeRow } from '../components/types';
import { useQuizT } from '../components/words';

/** RegradeQuestionData on the server. */
interface RegradeQuestion {
    readonly id: number;
    /** Null when it was drawn at random. */
    readonly number: number | null;
    readonly name: string;
    readonly kind: QuestionKind;
    readonly editUrl: string;
    readonly answers: number;
    readonly correction: Correction | null;
    readonly options: readonly Correction[];
    readonly versionId: number | null;
    readonly version: number | null;
    readonly problem: 'same' | 'draft' | 'choices' | 'essay' | null;
    readonly isOutdated: boolean;
}

type RegradeProps = QuizPageProps & {
    readonly questions: readonly RegradeQuestion[];
    /** A regrade that waits for someone to confirm it, or is running. */
    readonly open: number | null;
    readonly earlier: readonly RegradeRow[];
};

type Choices = Readonly<Partial<Record<number, Correction>>>;

export default function Regrade({ course, item, questions, open, earlier }: RegradeProps): ReactNode {
    const t = useQuizT();
    const [choices, setChoices] = useState<Choices>({});
    const form = useForm({ reason: '' });
    const errors: Readonly<Partial<Record<string, string>>> = form.errors;
    const changes = questions.flatMap(({ id }) => {
        const correction = choices[id];

        return correction === undefined ? [] : [{ questionId: id, correction }];
    });

    return (
        <CourseFrame
            course={course}
            title={`${item.title}: ${t('quizzes.regrade.title')}`}
            actions={
                <ButtonLink href={`/quizzes/${item.id}`} prefetch={false}>
                    {t('quizzes.receipt.back')}
                </ButtonLink>
            }
        >
            {open === null ? null : (
                <Alert tone="warning" title={t('quizzes.regrade.waiting')}>
                    <AppLink href={`/quiz-regrades/${open}`} prefetch={false}>
                        {t('quizzes.regrade.continue')}
                    </AppLink>
                </Alert>
            )}
            {questions.length === 0 ? (
                <EmptyState title={t('quizzes.regrade.empty')}>{t('quizzes.regrade.empty_text')}</EmptyState>
            ) : (
                <Form
                    onSubmit={() => {
                        form.transform((data) => ({ ...data, changes }));
                        form.post(`/quizzes/${item.id}/regrades`);
                    }}
                >
                    <p>{t('quizzes.regrade.intro')}</p>
                    {questions.map((question) => (
                        <Question
                            key={question.id}
                            question={question}
                            choice={choices[question.id] ?? null}
                            onChoose={(choice) => {
                                setChoices({ ...choices, [question.id]: choice });
                            }}
                        />
                    ))}
                    <TextArea
                        dir="auto"
                        rows={2}
                        maxLength={1000}
                        label={t('quizzes.regrade.reason')}
                        hint={t('quizzes.regrade.reason_hint')}
                        value={form.data.reason}
                        error={errors['reason']}
                        onChange={(event) => {
                            form.setData('reason', event.target.value);
                        }}
                    />
                    {errors['changes'] === undefined ? null : <Alert tone="danger" title={errors['changes']} />}
                    <Row>
                        <Button type="submit" variant="primary" disabled={changes.length === 0} busyLabel={form.processing && t('quizzes.regrade.step.checking')}>
                            {t('quizzes.regrade.check')}
                        </Button>
                    </Row>
                </Form>
            )}
            {earlier.length === 0 ? null : <Earlier rows={earlier} />}
        </CourseFrame>
    );
}

interface QuestionProps {
    readonly question: RegradeQuestion;
    readonly choice: Correction | null;
    readonly onChoose: (choice: Correction | undefined) => void;
}

function Question({ question, choice, onChoose }: QuestionProps): ReactNode {
    const t = useQuizT();
    const { id, number, name, answers, correction, options, problem, isOutdated, editUrl } = question;
    const title = number === null ? name : `${number}. ${name}`;

    return (
        <Card title={title}>
            <Stack gap={4}>
                <Row gap={2}>
                    <Badge>{t.plural('quizzes.regrade.answers', answers)}</Badge>
                    {number === null ? <Badge>{t('quizzes.regrade.drawn')}</Badge> : null}
                    {isOutdated ? (
                        <Badge tone="warning" icon="warning">
                            {t('quizzes.regrade.changed')}
                        </Badge>
                    ) : null}
                    {correction === null ? null : <Badge tone="info">{t(`quizzes.regrade.done.${correction}`)}</Badge>}
                </Row>
                <Select
                    wide
                    aria-label={`${title}: ${t('quizzes.regrade.choice')}`}
                    label={t('quizzes.regrade.choice')}
                    hint={choice === null ? (problem === null ? undefined : t(`quizzes.regrade.problem.${problem}`)) : t(`quizzes.regrade.hint.${choice}`)}
                    value={choice ?? ''}
                    options={[{ value: '', label: t('quizzes.regrade.keep') }, ...options.map((value) => ({ value, label: t(`quizzes.regrade.do.${value}`) }))]}
                    onChange={(event) => {
                        onChoose(options.find((value) => value === event.target.value));
                    }}
                />
                {problem === 'essay' ? null : (
                    <div>
                        <ButtonLink size="sm" icon="edit" href={editUrl} prefetch={false} aria-describedby={`question-${id}`}>
                            {t('quizzes.regrade.edit')}
                        </ButtonLink>
                        <span id={`question-${id}`} hidden>
                            {title}
                        </span>
                    </div>
                )}
            </Stack>
        </Card>
    );
}

function Earlier({ rows }: { readonly rows: readonly RegradeRow[] }): ReactNode {
    const t = useQuizT();
    const { deadline } = useFormat();
    const columns: readonly [Column<RegradeRow>, ...Column<RegradeRow>[]] = [
        {
            key: 'date',
            header: t('quizzes.regrade.date'),
            cell: ({ id, appliedAt, createdAt }) => (
                <AppLink href={`/quiz-regrades/${id}`} prefetch={false}>
                    {deadline(appliedAt ?? createdAt)}
                </AppLink>
            ),
        },
        { key: 'what', header: t('quizzes.regrade.what'), cell: (regrade) => <RegradeChanges regrade={regrade} /> },
        { key: 'reason', header: t('quizzes.regrade.reason'), cell: ({ reason }) => <bdi>{reason}</bdi> },
        { key: 'author', header: t('quizzes.regrade.author'), cell: ({ author }) => <bdi>{author ?? ''}</bdi> },
    ];

    return <DataTable cards caption={t('quizzes.regrade.earlier')} columns={columns} rows={rows} rowKey={({ id }) => id} />;
}
