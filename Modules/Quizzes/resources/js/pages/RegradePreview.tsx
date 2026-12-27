import { router, usePage, usePoll } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Badge, Button, ButtonLink, Card, Code, ConfirmDialog, CourseFrame, DataTable, Details, EmptyState, Pagination, Row, type AlertTone, type Column } from '@/ui';

import { RegradeChanges } from '../components/RegradeChanges';
import type { Pages, QuizPageProps, Regrade } from '../components/types';
import { useQuizT } from '../components/words';
import { listUrl } from '../listUrl';

/** RegradeResultData on the server. */
interface RegradeResult {
    readonly userId: number;
    readonly name: string;
    readonly studentNumber: string | null;
    /** Null while an answer waits for a person. */
    readonly oldPoints: number | null;
    readonly newPoints: number | null;
    readonly wasSeen: boolean;
    readonly isKept: boolean;
}

type RegradePreviewProps = QuizPageProps & {
    readonly regrade: Regrade;
    /** Only those whose points change, the greatest loss first. */
    readonly students: readonly RegradeResult[];
    readonly pages: Pages;
};

const tones: Readonly<Record<Regrade['status'], AlertTone>> = { checking: 'info', ready: 'info', applying: 'info', applied: 'success', cancelled: 'info', failed: 'danger' };

export default function RegradePreview({ course, item, regrade, students, pages }: RegradePreviewProps): ReactNode {
    const t = useQuizT();
    const { deadline } = useFormat();
    const { status, summary, reason, author, appliedAt, createdAt } = regrade;
    const isWorking = status === 'checking' || status === 'applying';
    // Before the first calculation there is nothing to show, and dropped numbers would only mislead.
    const hasNumbers = summary !== null && (status === 'ready' || status === 'applying' || status === 'applied');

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
            {isWorking ? <Watch /> : null}
            <Alert tone={tones[status]} {...(isWorking ? { icon: 'clock' as const } : {})} title={t(`quizzes.regrade.step.${status}`)}>
                {t(`quizzes.regrade.text.${status}`)}
            </Alert>
            {status === 'ready' && regrade.wasOutdated ? (
                <Alert tone="warning" title={t('quizzes.regrade.recalculated')}>
                    {t('quizzes.regrade.recalculated_text')}
                </Alert>
            ) : null}
            <Card title={t('quizzes.regrade.what')}>
                <Details
                    items={[
                        { key: 'changes', label: t('quizzes.questions'), value: <RegradeChanges regrade={regrade} /> },
                        { key: 'reason', label: t('quizzes.regrade.reason'), value: <bdi>{reason}</bdi> },
                        ...(author === null ? [] : [{ key: 'author', label: t('quizzes.regrade.author'), value: <bdi>{author}</bdi> }]),
                        { key: 'date', label: t('quizzes.regrade.date'), value: deadline(appliedAt ?? createdAt) },
                    ]}
                />
            </Card>
            {hasNumbers ? <Summary summary={summary} /> : null}
            {status === 'ready' ? <Decide regrade={regrade} /> : null}
            {hasNumbers ? <Students students={students} pages={pages} address={`/quiz-regrades/${regrade.id}`} isApplied={status === 'applied'} /> : null}
            {status === 'applied' || status === 'cancelled' || status === 'failed' ? (
                <div>
                    <ButtonLink href={`/quizzes/${item.id}/regrade`} prefetch={false}>
                        {t('quizzes.regrade.again')}
                    </ButtonLink>
                </div>
            ) : null}
        </CourseFrame>
    );
}

/** Asks the server every two seconds whether the work is done. */
function Watch(): ReactNode {
    usePoll(2000);

    return null;
}

const always = ['students', 'up', 'down'] as const;
const sometimes = ['other', 'nowPass', 'nowFail', 'seen', 'seenDown', 'kept', 'byHand', 'running'] as const;

function Summary({ summary }: { readonly summary: NonNullable<Regrade['summary']> }): ReactNode {
    const t = useQuizT();
    const { number } = useFormat();

    return (
        <Card title={t('quizzes.regrade.sum.title')}>
            <Details items={[...always, ...sometimes.filter((key) => summary[key] > 0)].map((key) => ({ key, label: t(`quizzes.regrade.sum.${key}`), value: number(summary[key]) }))} />
        </Card>
    );
}

function Decide({ regrade }: { readonly regrade: Regrade }): ReactNode {
    const t = useQuizT();
    const { regrade: problem } = usePage().props.errors;
    const [isAsking, setIsAsking] = useState(false);
    const [isSending, setIsSending] = useState(false);
    const address = `/quiz-regrades/${regrade.id}`;

    return (
        <>
            {problem === undefined ? null : <Alert tone="danger" title={problem} />}
            <Row>
                <Button
                    variant="primary"
                    busyLabel={isSending && t('quizzes.regrade.step.applying')}
                    onClick={() => {
                        setIsAsking(true);
                    }}
                >
                    {t('quizzes.regrade.apply')}
                </Button>
                <Button
                    onClick={() => {
                        router.delete(address);
                    }}
                >
                    {t('quizzes.regrade.drop')}
                </Button>
            </Row>
            <ConfirmDialog
                open={isAsking}
                title={t('quizzes.regrade.apply_title')}
                description={t('quizzes.regrade.apply_text')}
                confirmLabel={t('quizzes.regrade.apply')}
                onClose={() => {
                    setIsAsking(false);
                }}
                onConfirm={() => {
                    setIsAsking(false);
                    router.post(
                        `${address}/confirm`,
                        { checks: regrade.checks },
                        {
                            preserveScroll: true,
                            onStart: () => {
                                setIsSending(true);
                            },
                            onFinish: () => {
                                setIsSending(false);
                            },
                        },
                    );
                }}
            />
        </>
    );
}

interface StudentsProps {
    readonly students: readonly RegradeResult[];
    readonly pages: Pages;
    readonly address: string;
    readonly isApplied: boolean;
}

function Students({ students, pages, address, isApplied }: StudentsProps): ReactNode {
    const t = useQuizT();
    const { number } = useFormat();
    const points = (value: number | null): ReactNode => (value === null ? t('quizzes.state.needs_grading') : <bdi dir="ltr">{number(value, 2)}</bdi>);
    const columns: readonly [Column<RegradeResult>, ...Column<RegradeResult>[]] = [
        { key: 'name', header: t('quizzes.results.student'), cell: ({ name }) => <bdi>{name}</bdi> },
        ...(students.some(({ studentNumber }) => studentNumber !== null)
            ? [{ key: 'id', header: t('quizzes.results.id'), kind: 'id' as const, cell: ({ studentNumber }: RegradeResult) => <Code>{studentNumber ?? ''}</Code> }]
            : []),
        { key: 'before', header: t('quizzes.regrade.before'), kind: 'number', cell: ({ oldPoints }) => points(oldPoints) },
        { key: 'after', header: t('quizzes.regrade.after'), kind: 'number', cell: ({ newPoints }) => points(newPoints) },
        {
            key: 'note',
            header: t('quizzes.regrade.note'),
            cell: ({ wasSeen, isKept }) => (
                <Row gap={2}>
                    {wasSeen ? <Badge>{t('quizzes.regrade.seen')}</Badge> : null}
                    {isKept ? <Badge icon="lock">{t('quizzes.regrade.kept')}</Badge> : null}
                </Row>
            ),
        },
    ];

    if (students.length === 0) {
        return <EmptyState title={t('quizzes.regrade.nobody')}>{isApplied ? null : t('quizzes.regrade.nobody_text')}</EmptyState>;
    }

    return (
        <>
            <DataTable cards caption={t('quizzes.regrade.list')} columns={columns} rows={students} rowKey={({ userId }) => userId} />
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(address, { page })} /> : null}
        </>
    );
}
