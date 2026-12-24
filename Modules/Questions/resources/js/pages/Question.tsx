import { router } from '@inertiajs/react';
import { useId, useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import {
    Alert,
    AnswerInput,
    AnswerReview,
    AppLink,
    Badge,
    Button,
    ButtonLink,
    Card,
    CourseFrame,
    Details,
    Prose,
    QuestionCard,
    ResultBadge,
    Row,
    Stack,
    type Answer,
    type AnswerKey,
    type CourseHeader,
    type StudentQuestion,
} from '@/ui';

import { tryAnswer, type MarkedAnswer } from '../components/tryAnswer';
import { statusTones, type QuestionUse, type VersionStatus } from '../components/types';
import { useQuestionT } from '../components/words';

import '../components/questions.css';

interface QuestionProps {
    readonly course: CourseHeader;
    readonly id: number;
    readonly name: string;
    /** The version on the page. */
    readonly shownId: number;
    readonly mark: number;
    readonly question: StudentQuestion;
    readonly answerKey: AnswerKey;
    readonly versions: readonly {
        readonly id: number;
        readonly version: number;
        readonly status: VersionStatus;
        readonly name: string;
        readonly author: string | null;
        readonly isUsed: boolean;
        readonly createdAt: string;
    }[];
    readonly uses: readonly QuestionUse[];
    readonly canChange: boolean;
}

export default function Question({ course, id, name, shownId, versions, uses, canChange, ...shown }: QuestionProps): ReactNode {
    const t = useQuestionT();
    const { date } = useFormat();

    return (
        <CourseFrame
            course={course}
            title={name}
            actions={
                canChange ? (
                    <Row>
                        <Button
                            icon="copy"
                            onClick={() => {
                                router.post(`/questions/${id}/duplicate`);
                            }}
                        >
                            {t('questions.duplicate')}
                        </Button>
                        <ButtonLink icon="edit" variant="primary" href={`/questions/${id}/edit`} prefetch={false}>
                            {t('ui.edit')}
                        </ButtonLink>
                    </Row>
                ) : null
            }
        >
            <Try key={shownId} id={id} shownId={shownId} {...shown} />
            <Card title={t('questions.uses')}>
                {uses.length === 0 ? (
                    <p>{t('questions.uses_none')}</p>
                ) : (
                    <ul className="k-lines">
                        {uses.map(({ title, url, attempts }) => (
                            <li key={url}>
                                <AppLink href={url}>
                                    <bdi>{title}</bdi>
                                </AppLink>
                                <span className="k-field__hint">{t.plural('questions.attempts', attempts)}</span>
                            </li>
                        ))}
                    </ul>
                )}
            </Card>
            <Card title={t('questions.history')}>
                <ul className="k-lines">
                    {versions.map((version) => (
                        <li key={version.id}>
                            <AppLink href={`/questions/${id}?version=${version.id}`} aria-current={version.id === shownId ? 'true' : undefined}>
                                {t('questions.version', { number: version.version })}
                            </AppLink>
                            <Badge tone={statusTones[version.status]}>{t(`questions.status.${version.status}`)}</Badge>
                            {version.isUsed ? <Badge>{t('questions.answered')}</Badge> : null}
                            <span className="k-field__hint">
                                {date(version.createdAt)}
                                {version.author === null ? null : (
                                    <>
                                        {' · '}
                                        <bdi>{version.author}</bdi>
                                    </>
                                )}
                            </span>
                        </li>
                    ))}
                </ul>
            </Card>
        </CourseFrame>
    );
}

interface TryProps {
    readonly id: number;
    readonly shownId: number;
    readonly mark: number;
    readonly question: StudentQuestion;
    readonly answerKey: AnswerKey;
}

/** The question as a student gets it. The server marks the teacher's answer the way it does in an exam. */
function Try({ id, shownId, mark, question, answerKey }: TryProps): ReactNode {
    const t = useQuestionT();
    const { number } = useFormat();
    const stemId = useId();
    const [answer, setAnswer] = useState<Answer | null>(null);
    const [marked, setMarked] = useState<MarkedAnswer | 'busy' | 'failed' | null>(null);
    const [withKey, setWithKey] = useState(false);
    const isMarked = typeof marked === 'object' && marked !== null;

    const check = async (): Promise<void> => {
        setMarked('busy');
        setMarked((await tryAnswer(id, shownId, answer)) ?? 'failed');
    };

    return (
        <QuestionCard
            number={1}
            total={1}
            points={mark}
            stemId={stemId}
            stem={<Prose html={question.text} />}
            badge={isMarked ? <ResultBadge result={marked.result} /> : null}
            footer={
                <Row>
                    <Button
                        busyLabel={marked === 'busy' && t('questions.checking')}
                        onClick={() => {
                            void check();
                        }}
                    >
                        {t('questions.check')}
                    </Button>
                    <Button
                        variant="ghost"
                        aria-pressed={withKey}
                        onClick={() => {
                            setWithKey(!withKey);
                        }}
                    >
                        {t('questions.show_key')}
                    </Button>
                </Row>
            }
        >
            <Stack gap={4}>
                {withKey ? (
                    <AnswerReview question={question} answer={answer} answerKey={answerKey} />
                ) : (
                    <AnswerInput
                        question={question}
                        value={answer}
                        labelledBy={stemId}
                        onChange={(next) => {
                            setAnswer(next);
                            setMarked(null);
                        }}
                    />
                )}
                {marked === 'failed' ? <Alert tone="danger" title={t('ui.network_error')} /> : null}
                {isMarked ? (
                    <Details
                        items={[
                            ...(marked.fraction === null ? [] : [{ key: 'mark', label: t('questions.form.mark'), value: <bdi dir="ltr">{`${number(marked.fraction * mark, 3)} / ${number(mark, 3)}`}</bdi> }]),
                            ...marked.feedback.map((html, index) => ({ key: `feedback-${index}`, label: t('questions.form.feedback'), value: <Prose html={html} /> })),
                        ]}
                    />
                ) : null}
                {withKey && answerKey.generalFeedback !== null ? <Details items={[{ key: 'general', label: t('questions.form.explanation'), value: <Prose html={answerKey.generalFeedback} /> }]} /> : null}
                {withKey && answerKey.graderInfo !== null ? <Details items={[{ key: 'grader', label: t('questions.form.grader_info'), value: <Prose html={answerKey.graderInfo} /> }]} /> : null}
            </Stack>
        </QuestionCard>
    );
}
