import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, AppLink, Badge, Button, ButtonLink, Card, DataTable, Details, EmptyState, Pagination, Row, Stack } from '@/ui';

import { RunStatus } from '../components/RunStatus';
import { SisFrame } from '../components/SisFrame';
import { listUrl, type Pages, type Run } from '../components/types';
import { useRefresh } from '../components/useRefresh';
import { useSisT } from '../components/words';

const home = '/admin/student-system';

interface Connection {
    readonly system: string;
    readonly isPaused: boolean;
    readonly lastSuccessAt: string | null;
    /** How many syncs in a row have failed. */
    readonly failures: number;
    readonly termCount: number;
}

interface OverviewProps {
    readonly connection: Connection | null;
    readonly nightlyAt: string;
    readonly isActive: boolean;
    readonly heldRunId: number | null;
    readonly problemCount: number;
    readonly runs: readonly Run[];
    readonly pages: Pages;
    readonly canConfigure: boolean;
}

export default function Overview({ connection, canConfigure, ...rest }: OverviewProps): ReactNode {
    const t = useSisT();

    if (connection === null) {
        return (
            <SisFrame tab="overview" canConfigure={canConfigure}>
                <EmptyState
                    title={t('sis.none.title')}
                    actions={
                        canConfigure ? (
                            <ButtonLink variant="primary" href={`${home}/connection`}>
                                {t('sis.connect')}
                            </ButtonLink>
                        ) : undefined
                    }
                >
                    {t('sis.none.text')} {canConfigure ? null : t('sis.none.ask')}
                </EmptyState>
            </SisFrame>
        );
    }

    return <Connected connection={connection} canConfigure={canConfigure} {...rest} />;
}

function Connected({
    connection,
    nightlyAt,
    isActive,
    heldRunId,
    problemCount,
    runs,
    pages,
    canConfigure,
}: OverviewProps & { readonly connection: Connection }): ReactNode {
    const t = useSisT();
    const { deadline } = useFormat();
    const [error, setError] = useState<string>();
    useRefresh(isActive);

    return (
        <SisFrame
            tab="overview"
            canConfigure={canConfigure}
            actions={
                <Button
                    variant="primary"
                    disabled={isActive || connection.isPaused}
                    onClick={() => {
                        setError(undefined);
                        router.post(
                            `${home}/runs`,
                            {},
                            {
                                preserveScroll: true,
                                onError: ({ sync }) => {
                                    setError(sync);
                                },
                            },
                        );
                    }}
                >
                    {t('sis.start')}
                </Button>
            }
        >
            {error === undefined ? null : <Alert tone="danger" title={error} />}
            {heldRunId === null ? null : (
                <Alert tone="warning" icon="warning" title={t('sis.held_title')}>
                    <AppLink href={`${home}/runs/${heldRunId}`}>{t('sis.held_open')}</AppLink>
                </Alert>
            )}
            {connection.failures === 0 ? null : (
                <Alert tone="danger" title={t.plural('sis.failing_title', connection.failures)}>
                    {t('sis.failing_text')}
                </Alert>
            )}
            {isActive ? (
                <Alert icon="clock" title={t('sis.running_title')}>
                    {t('sis.running_text')}
                </Alert>
            ) : null}
            {problemCount === 0 ? null : (
                <Alert title={t.plural('sis.problems_title', problemCount)}>
                    <AppLink href={`${home}/problems`}>{t('sis.problems_open')}</AppLink>
                </Alert>
            )}
            <Card
                title={connection.system}
                action={
                    <Button
                        size="sm"
                        onClick={() => {
                            router.put(`${home}/paused`, { paused: !connection.isPaused }, { preserveScroll: true });
                        }}
                    >
                        {t(connection.isPaused ? 'sis.resume' : 'sis.pause')}
                    </Button>
                }
            >
                <Stack gap={4}>
                    <Details
                        items={[
                            {
                                key: 'success',
                                label: t('sis.last_success'),
                                value: connection.lastSuccessAt === null ? t('sis.never') : deadline(connection.lastSuccessAt),
                            },
                            {
                                key: 'next',
                                label: t('sis.next'),
                                value: connection.isPaused ? <Badge tone="warning">{t('sis.paused')}</Badge> : t('sis.nightly', { time: nightlyAt }),
                            },
                        ]}
                    />
                    {connection.termCount === 0 ? <p>{t('sis.no_terms')}</p> : null}
                </Stack>
            </Card>
            {runs.length === 0 ? (
                <EmptyState title={t('sis.no_runs')}>{t('sis.no_runs_text')}</EmptyState>
            ) : (
                <DataTable
                    cards
                    caption={t('sis.runs')}
                    rows={runs}
                    rowKey={({ id }) => id}
                    columns={[
                        { key: 'when', header: t('sis.when'), cell: (run) => <AppLink href={`${home}/runs/${run.id}`}>{deadline(run.queuedAt)}</AppLink> },
                        {
                            key: 'status',
                            header: t('sis.status'),
                            cell: (run) => (
                                <Row gap={2}>
                                    <RunStatus status={run.status} />
                                </Row>
                            ),
                        },
                        {
                            key: 'changes',
                            header: t('sis.changed'),
                            cell: (run) => (run.changeCount === 0 ? t('sis.no_changes') : t.plural('sis.changes', run.changeCount)),
                        },
                        { key: 'by', header: t('sis.started_by'), cell: (run) => run.startedBy ?? t(`sis.trigger.${run.trigger}`) },
                    ]}
                />
            )}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(home, { page })} /> : null}
        </SisFrame>
    );
}
