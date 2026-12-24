import { Head, router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Breadcrumbs, Button, Card, Code, ConfirmDialog, DataTable, Details, EmptyState, FilterChips, PageHeader, Pagination, Row, Stack } from '@/ui';

import { RunStatus } from '../components/RunStatus';
import { actions, entities, isActive, listUrl, type Pages, type Run as SyncRun, type SyncAction, type SyncEntity } from '../components/types';
import { useRefresh } from '../components/useRefresh';
import { fieldName, useSisT, valueText } from '../components/words';

const home = '/admin/student-system';

/** ChangeRowData on the server. */
interface Change {
    readonly id: number;
    readonly entity: SyncEntity;
    readonly action: SyncAction;
    readonly externalId: string;
    readonly name: string | null;
    readonly course: string | null;
    readonly values: readonly { readonly field: string; readonly before: string; readonly after: string }[];
}

interface RunProps {
    readonly run: SyncRun;
    readonly holdReason: 'many_accounts' | 'many_members' | 'course_emptied' | null;
    /** The largest groups. The total counts all of them. */
    readonly held: {
        readonly groups: readonly { readonly courseId: number | null; readonly course: string | null; readonly people: number }[];
        readonly total: number;
    };
    readonly changes: readonly Change[];
    readonly pages: Pages;
    readonly filter: { readonly entity: SyncEntity | null };
}

export default function Run({ run, holdReason, held, changes, pages, filter }: RunProps): ReactNode {
    const t = useSisT();
    const { deadline, number } = useFormat();
    const path = `${home}/runs/${run.id}`;
    const title = t('sis.run', { time: deadline(run.queuedAt) });
    useRefresh(isActive(run));

    const countsText = (counts: NonNullable<SyncRun['counts'][SyncEntity]>): string =>
        actions.flatMap((action) => (counts[action] === undefined ? [] : [`${t(`sis.action.${action}`)}: ${number(counts[action])}`])).join(' · ');
    const summary = entities.flatMap((entity) => {
        const counts = run.counts[entity];

        return counts === undefined
            ? []
            : [{ key: entity, label: t(`sis.entity.${entity}`), value: countsText(counts) }];
    });

    return (
        <Stack>
            <Head title={title} />
            <Breadcrumbs trail={[{ label: t('sis.title'), href: home }]} current={title} />
            <PageHeader title={title} />
            {run.failure === null ? null : (
                <Alert tone="danger" title={t(`sis.failure.${run.failure}`)}>
                    {t('sis.failed_next')}
                </Alert>
            )}
            {run.status === 'held_for_approval' && holdReason !== null ? <Decision path={path} reason={t(`sis.hold.${holdReason}`)} held={held} /> : null}
            <Card title={t('sis.changed')}>
                <Details
                    items={[
                        { key: 'status', label: t('sis.status'), value: <RunStatus status={run.status} /> },
                        { key: 'by', label: t('sis.started_by'), value: run.startedBy ?? t(`sis.trigger.${run.trigger}`) },
                        ...(run.finishedAt === null ? [] : [{ key: 'finished', label: t('sis.finished'), value: deadline(run.finishedAt) }]),
                        ...summary,
                    ]}
                />
            </Card>
            {run.changeCount === 0 ? null : (
                <FilterChips
                    label={t('sis.what')}
                    value={filter.entity ?? 'all'}
                    options={(['all', ...entities] as const).map((value) => ({ value, label: t(`sis.entity.${value}`) }))}
                    onChange={(entity) => {
                        router.visit(listUrl(path, { entity: entity === 'all' ? null : entity }), { preserveState: true, preserveScroll: true });
                    }}
                />
            )}
            {changes.length === 0 ? null : (
                <DataTable
                    cards
                    caption={t('sis.changed')}
                    rows={changes}
                    rowKey={({ id }) => id}
                    columns={[
                        {
                            key: 'what',
                            header: t('sis.what'),
                            cell: (change) => (change.course === null ? (change.name ?? t('sis.gone')) : `${change.name ?? t('sis.gone')} · ${change.course}`),
                        },
                        { key: 'happened', header: t('sis.happened'), cell: (change) => t(`sis.action.${change.action}`) },
                        { key: 'values', header: t('sis.values'), cell: (change) => <Values values={change.values} /> },
                        { key: 'id', header: t('sis.title'), cell: (change) => <Code>{change.externalId}</Code> },
                    ]}
                />
            )}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(path, { entity: filter.entity, page })} /> : null}
        </Stack>
    );
}

function Values({ values }: Pick<Change, 'values'>): ReactNode {
    const t = useSisT();

    return values.length === 0 ? null : (
        <Stack gap={1}>
            {values.map(({ field, before, after }) => (
                <span key={field}>
                    {fieldName(t, field)}:{' '}
                    {before === '' ? null : (
                        <>
                            <del>
                                <bdi>{valueText(t, field, before)}</bdi>
                            </del>{' '}
                        </>
                    )}
                    <bdi>{valueText(t, field, after)}</bdi>
                </span>
            ))}
        </Stack>
    );
}

type DecisionProps = Pick<RunProps, 'held'> & {
    readonly path: string;
    readonly reason: string;
};

function Decision({ path, reason, held }: DecisionProps): ReactNode {
    const t = useSisT();
    const { number } = useFormat();
    const [asking, setAsking] = useState(false);
    const [error, setError] = useState<string>();
    const onError = ({ removals }: Readonly<Record<string, string>>): void => {
        setError(removals);
    };

    return (
        <>
            <Alert tone="warning" icon="warning" title={reason}>
                {t('sis.hold.text')}
            </Alert>
            {error === undefined ? null : <Alert tone="danger" title={error} />}
            {held.groups.length === 0 ? (
                <EmptyState title={t('sis.no_changes')}>{t('sis.hold.text')}</EmptyState>
            ) : (
                <DataTable
                    caption={t('sis.held.title')}
                    rows={held.groups}
                    rowKey={({ courseId }) => courseId ?? 0}
                    columns={[
                        { key: 'course', header: t('sis.entity.course'), cell: ({ course }) => course ?? t('sis.held.accounts') },
                        { key: 'people', header: t('sis.held.people'), kind: 'number', cell: ({ people }) => number(people) },
                    ]}
                />
            )}
            <Row>
                <Button
                    onClick={() => {
                        router.delete(`${path}/removals`, { preserveScroll: true, onError });
                    }}
                >
                    {t('sis.held.discard')}
                </Button>
                <Button
                    variant="danger"
                    onClick={() => {
                        setAsking(true);
                    }}
                >
                    {t('sis.held.approve')}
                </Button>
            </Row>
            <ConfirmDialog
                destructive
                open={asking}
                onClose={() => {
                    setAsking(false);
                }}
                title={t.plural('sis.held.approve_title', held.total)}
                description={t('sis.held.approve_text')}
                confirmLabel={t('sis.held.approve')}
                onConfirm={() => {
                    setAsking(false);
                    router.post(`${path}/removals`, {}, { preserveScroll: true, onError });
                }}
            />
        </>
    );
}
