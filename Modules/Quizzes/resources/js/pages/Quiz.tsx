import { useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, AppLink, Badge, Button, ButtonLink, Card, Code, Columns, CourseFrame, DataTable, Details, Form, Prose, Row, Stack, TextField, type Column } from '@/ui';

import { stateTones } from '../components/attemptWords';
import type { AttemptRow, AttemptState, QuizFacts, QuizPageProps } from '../components/types';
import { useQuizT } from '../components/words';

import '../components/exam.css';

interface OwnAttempts {
    readonly rows: readonly AttemptRow[];
    readonly points: number | null;
    readonly running: number | null;
}

interface StaffView {
    /** Why nobody can start. */
    readonly problem: string | null;
    readonly states: Readonly<Partial<Record<AttemptState, number>>>;
    readonly canEdit: boolean;
    readonly canGrade: boolean;
    readonly canSeeResults: boolean;
    readonly canRegrade: boolean;
    /** A question changed after students answered it. */
    readonly isOutdated: boolean;
}

type QuizProps = QuizPageProps & {
    readonly facts: QuizFacts;
    readonly attempts: OwnAttempts | null;
    readonly staff: StaffView | null;
};

export default function Quiz({ course, item, facts, attempts, staff }: QuizProps): ReactNode {
    const t = useQuizT();
    const address = `/quizzes/${item.id}`;

    return (
        <CourseFrame
            course={course}
            title={item.title}
            meta={item.isVisible ? null : <Badge icon="lock">{t('ui.hidden')}</Badge>}
            actions={
                staff?.canEdit === true ? (
                    <Row>
                        <ButtonLink icon="edit" href={`${address}/edit`} prefetch={false}>
                            {t('quizzes.settings')}
                        </ButtonLink>
                        <ButtonLink icon="clock" href={`${address}/extensions`} prefetch={false}>
                            {t('quizzes.extensions.title')}
                        </ButtonLink>
                        <ButtonLink icon="list" href={`${address}/questions`} prefetch={false}>
                            {t('quizzes.questions')}
                        </ButtonLink>
                    </Row>
                ) : null
            }
        >
            <Columns side={staff === null ? null : <Staff address={address} staff={staff} />}>
                {item.description === null ? null : <Prose html={item.description} />}
                {attempts === null ? null : <Start address={address} facts={facts} attempts={attempts} />}
                <Facts facts={facts} />
                {attempts === null || attempts.rows.length === 0 ? null : <Attempts facts={facts} attempts={attempts} />}
            </Columns>
        </CourseFrame>
    );
}

function Facts({ facts }: { readonly facts: QuizFacts }): ReactNode {
    const t = useQuizT();
    const { deadline, number } = useFormat();
    const { opensAt, closesAt, timeLimit, attemptsAllowed, gradeMethod, navigation, review, questions, maxPoints, passPoints } = facts;

    return (
        <Card title={t('quizzes.facts.title')} action={facts.isExtended ? <Badge tone="info">{t('quizzes.extensions.badge')}</Badge> : null}>
            <Details
                items={[
                    ...(opensAt === null ? [] : [{ key: 'opens', label: t('quizzes.facts.opens'), value: deadline(opensAt) }]),
                    ...(closesAt === null ? [] : [{ key: 'closes', label: t('quizzes.facts.closes'), value: deadline(closesAt) }]),
                    { key: 'time', label: t('quizzes.facts.time'), value: timeLimit === null ? t('quizzes.facts.no_limit') : t.plural('quizzes.minutes', timeLimit) },
                    { key: 'questions', label: t('quizzes.questions'), value: number(questions) },
                    ...(maxPoints === null ? [] : [{ key: 'points', label: t('quizzes.facts.points'), value: number(maxPoints, 3) }]),
                    ...(passPoints === null ? [] : [{ key: 'pass', label: t('quizzes.facts.pass'), value: number(passPoints, 3) }]),
                    { key: 'attempts', label: t('quizzes.facts.attempts'), value: attemptsAllowed === null ? t('quizzes.facts.unlimited') : number(attemptsAllowed) },
                    ...(attemptsAllowed === 1 ? [] : [{ key: 'counts', label: t('quizzes.facts.counts'), value: t(`quizzes.method.${gradeMethod}`) }]),
                    ...(navigation === 'free' ? [] : [{ key: 'order', label: t('quizzes.facts.order'), value: t('quizzes.facts.order_fixed') }]),
                    { key: 'review', label: t('quizzes.facts.review'), value: t(`quizzes.review_preset.${review}`) },
                ]}
            />
        </Card>
    );
}

function Start({ address, facts, attempts }: { readonly address: string; readonly facts: QuizFacts; readonly attempts: OwnAttempts }): ReactNode {
    const t = useQuizT();
    const { deadline } = useFormat();
    const form = useForm({ password: '' });
    const errors: Readonly<Partial<Record<string, string>>> = form.errors;
    const isRunning = attempts.running !== null;
    const left = facts.attemptsAllowed === null ? Infinity : facts.attemptsAllowed - attempts.rows.length;
    const [now] = useState(() => Date.now());
    const isEarly = facts.opensAt !== null && Date.parse(facts.opensAt) > now;
    const isClosed = facts.closesAt !== null && Date.parse(facts.closesAt) <= now;

    if (!isRunning && (isEarly || isClosed || left <= 0)) {
        if (isEarly) {
            return <Alert title={t('quizzes.start.early', { date: deadline(facts.opensAt ?? '') })} />;
        }

        return <Alert title={t(isClosed ? 'quizzes.problem.closed' : 'quizzes.problem.none_left')} />;
    }

    return (
        <Card title={isRunning ? t('quizzes.start.running') : t('quizzes.start.ready')}>
            <Form
                onSubmit={() => {
                    form.post(`${address}/attempts`);
                }}
            >
                {errors['quiz'] === undefined ? null : <Alert tone="danger" title={errors['quiz']} />}
                <p>{t(isRunning ? 'quizzes.start.running_text' : facts.timeLimit === null ? 'quizzes.start.text' : 'quizzes.start.timed_text')}</p>
                {facts.hasNetworks ? <p className="k-field__hint">{t('quizzes.start.network')}</p> : null}
                {facts.hasPassword && !isRunning ? (
                    <TextField
                        dir="auto"
                        autoComplete="off"
                        label={t('quizzes.start.password')}
                        hint={t('quizzes.start.password_hint')}
                        value={form.data.password}
                        error={errors['password']}
                        onChange={(event) => {
                            form.setData('password', event.target.value);
                        }}
                    />
                ) : null}
                <Row>
                    <Button type="submit" variant="primary" size="lg" busyLabel={form.processing && t('quizzes.attempt.loading')}>
                        {t(isRunning ? 'quizzes.start.continue' : 'quizzes.start.start')}
                    </Button>
                </Row>
            </Form>
        </Card>
    );
}

function Attempts({ facts, attempts: { rows, points } }: { readonly facts: QuizFacts; readonly attempts: OwnAttempts }): ReactNode {
    const t = useQuizT();
    const { deadline, number } = useFormat();
    const finished = rows.filter(({ submittedAt }) => submittedAt !== null);
    const max = facts.maxPoints === null ? '' : ` / ${number(facts.maxPoints, 3)}`;
    const columns: readonly [Column<AttemptRow>, ...Column<AttemptRow>[]] = [
        {
            key: 'number',
            header: t('quizzes.attempt_one'),
            cell: (row) => (
                <AppLink href={`/attempts/${row.id}`} prefetch={false}>
                    {t('quizzes.attempt_number', { number: row.number })}
                </AppLink>
            ),
        },
        { key: 'submitted', header: t('quizzes.submitted_at'), cell: ({ submittedAt }) => (submittedAt === null ? '' : deadline(submittedAt)) },
        { key: 'receipt', header: t('quizzes.receipt.code'), kind: 'id', cell: ({ receipt }) => <Code>{receipt ?? ''}</Code> },
        {
            key: 'points',
            header: t('quizzes.facts.points'),
            kind: 'number',
            cell: (row) => (row.points === null ? t(row.state === 'graded' ? 'quizzes.points_later' : `quizzes.state.${row.state}`) : <bdi dir="ltr">{number(row.points, 2) + max}</bdi>),
        },
    ];

    return finished.length === 0 ? null : (
        <Stack gap={3}>
            {points === null ? null : <Alert tone="success" title={t('quizzes.your_points', { points: `${number(points, 2)}${max}` })} />}
            <DataTable cards caption={t('quizzes.your_attempts')} columns={columns} rows={finished} rowKey={({ id }) => id} />
        </Stack>
    );
}

function Staff({ address, staff }: { readonly address: string; readonly staff: StaffView }): ReactNode {
    const t = useQuizT();
    const { number } = useFormat();
    const form = useForm({});
    const states = (['in_progress', 'needs_grading', 'graded'] as const).map((state) => ({ state, count: staff.states[state] ?? 0 }));

    return (
        <Card title={t('quizzes.staff.title')}>
            <Stack gap={4}>
                {staff.problem === null ? null : (
                    <Alert tone="warning" title={staff.problem}>
                        {t('quizzes.staff.problem')}
                    </Alert>
                )}
                {staff.isOutdated ? (
                    <Alert tone="warning" icon="warning" title={t('quizzes.regrade.outdated')}>
                        {t('quizzes.regrade.outdated_text')}
                    </Alert>
                ) : null}
                <Details items={states.map(({ state, count }) => ({ key: state, label: t(`quizzes.state.${state}`), value: <Badge tone={count === 0 ? 'neutral' : stateTones[state]}>{number(count)}</Badge> }))} />
                <Row>
                    {staff.canSeeResults ? (
                        <ButtonLink icon="grades" href={`${address}/results`} prefetch={false}>
                            {t('quizzes.results.title')}
                        </ButtonLink>
                    ) : null}
                    {staff.canGrade ? (
                        <ButtonLink icon="edit" href={`${address}/grading`} prefetch={false}>
                            {t('quizzes.grading.title')}
                        </ButtonLink>
                    ) : null}
                    {staff.canRegrade ? (
                        <ButtonLink icon="check" href={`${address}/regrade`} prefetch={false}>
                            {t('quizzes.regrade.title')}
                        </ButtonLink>
                    ) : null}
                    <Button
                        disabled={staff.problem !== null}
                        busyLabel={form.processing && t('quizzes.attempt.loading')}
                        onClick={() => {
                            form.post(`${address}/preview`);
                        }}
                    >
                        {t('quizzes.preview')}
                    </Button>
                </Row>
            </Stack>
        </Card>
    );
}
