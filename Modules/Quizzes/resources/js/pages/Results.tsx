import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { AppLink, Badge, Button, ButtonLink, Card, Code, CourseFrame, DataTable, Details, EmptyState, Form, GroupSelect, Pagination, Row, TextField, type Column, type GroupPicker } from '@/ui';

import { stateTones } from '../components/attemptWords';
import type { AttemptRow, Pages, QuizPageProps } from '../components/types';
import { useQuizT } from '../components/words';
import { listUrl } from '../listUrl';

/** ResultRowData on the server. */
interface ResultRow {
    readonly userId: number;
    readonly name: string;
    readonly studentNumber: string | null;
    readonly attempts: readonly AttemptRow[];
}

type ResultsProps = QuizPageProps & {
    /** QuizSummaryData */
    readonly summary: {
        readonly running: number;
        readonly finished: number;
        readonly toGrade: number;
        readonly late: number;
        readonly average: number | null;
        readonly median: number | null;
        readonly highest: number | null;
        readonly lowest: number | null;
    };
    readonly maxPoints: number | null;
    readonly students: readonly ResultRow[];
    readonly pages: Pages;
    readonly search: string;
    readonly groups: GroupPicker;
};

export default function Results({ course, item, summary, maxPoints, students, pages, search, groups }: ResultsProps): ReactNode {
    const t = useQuizT();
    const { deadline, number } = useFormat();
    const [text, setText] = useState(search);
    const address = `/quizzes/${item.id}/results`;
    const inGroup = { group: groups.selected };
    const counts = ['running', 'finished', 'toGrade', 'late'] as const;
    const points = ['average', 'median', 'highest', 'lowest'] as const;

    const columns: readonly [Column<ResultRow>, ...Column<ResultRow>[]] = [
        { key: 'name', header: t('quizzes.results.student'), cell: ({ name }) => <bdi>{name}</bdi> },
        ...(students.some(({ studentNumber }) => studentNumber !== null)
            ? [{ key: 'id', header: t('quizzes.results.id'), kind: 'id' as const, cell: ({ studentNumber }: ResultRow) => <Code>{studentNumber ?? ''}</Code> }]
            : []),
        {
            key: 'attempts',
            header: t('quizzes.your_attempts'),
            cell: ({ attempts }) =>
                attempts.length === 0 ? (
                    <Badge>{t('quizzes.results.none')}</Badge>
                ) : (
                    <Row gap={2}>
                        {attempts.map((attempt) => (
                            <AppLink key={attempt.id} href={`/attempts/${attempt.id}/review`} prefetch={false}>
                                <Badge tone={stateTones[attempt.state]}>
                                    {attempts.length === 1 ? null : `${attempt.number}. `}
                                    {attempt.points === null ? t(`quizzes.state.${attempt.state}`) : <bdi dir="ltr">{number(attempt.points, 2)}</bdi>}
                                </Badge>
                            </AppLink>
                        ))}
                    </Row>
                ),
        },
        {
            key: 'submitted',
            header: t('quizzes.submitted_at'),
            cell: ({ attempts }) => {
                const last = attempts.findLast(({ submittedAt }) => submittedAt !== null)?.submittedAt ?? null;

                return last === null ? '' : deadline(last);
            },
        },
    ];

    return (
        <CourseFrame
            course={course}
            title={`${item.title}: ${t('quizzes.results.title')}`}
            actions={
                <Row>
                    <ButtonLink href={`/quizzes/${item.id}`} prefetch={false}>
                        {t('quizzes.receipt.back')}
                    </ButtonLink>
                    <ButtonLink icon="edit" href={listUrl(`/quizzes/${item.id}/grading`, inGroup)} prefetch={false}>
                        {t('quizzes.grading.title')}
                    </ButtonLink>
                </Row>
            }
        >
            <GroupSelect
                picker={groups}
                onChange={(group) => {
                    router.visit(listUrl(address, { search, group }), { preserveState: true });
                }}
            />
            <Card title={t('quizzes.results.summary')}>
                <Details
                    items={[
                        ...counts.map((key) => ({ key, label: t(`quizzes.results.${key}`), value: number(summary[key]) })),
                        ...points.flatMap((key) => {
                            const value = summary[key];

                            return value === null
                                ? []
                                : [{ key, label: t(`quizzes.results.${key}`), value: <bdi dir="ltr">{maxPoints === null ? number(value, 2) : `${number(value, 2)} / ${number(maxPoints, 3)}`}</bdi> }];
                        }),
                    ]}
                />
            </Card>
            <Form
                onSubmit={() => {
                    router.visit(listUrl(address, { ...inGroup, search: text.trim() }), { preserveState: true });
                }}
            >
                <Row fields>
                    <TextField
                        type="search"
                        label={t('quizzes.results.find')}
                        value={text}
                        onChange={(event) => {
                            setText(event.target.value);
                        }}
                    />
                    <Button type="submit" icon="search">
                        {t('ui.search')}
                    </Button>
                </Row>
            </Form>
            {students.length === 0 ? (
                <EmptyState title={t('quizzes.results.empty')}>{t('ui.no_results')}</EmptyState>
            ) : (
                <DataTable cards caption={t('quizzes.results.title')} columns={columns} rows={students} rowKey={({ userId }) => userId} />
            )}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(address, { ...inGroup, search, page })} /> : null}
        </CourseFrame>
    );
}
