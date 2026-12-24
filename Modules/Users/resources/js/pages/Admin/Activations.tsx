import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { AppLink, ButtonLink, DataTable, EmptyState, PageHeader, Pagination, Stack } from '@/ui';

import type { ActivationRun } from '../../components/types';
import { useUsersT } from '../../components/useUsersT';

interface ActivationsProps {
    readonly runs: readonly ActivationRun[];
    readonly total: number;
    readonly perPage: number;
    readonly page: number;
    readonly createUrl: string;
}

export default function Activations({ runs, total, perPage, page, createUrl }: ActivationsProps): ReactNode {
    const t = useUsersT();
    const { deadline, number } = useFormat();

    return (
        <Stack>
            <Head title={t('users.activation.title')} />
            <PageHeader
                title={t('users.activation.title')}
                meta={t('users.activation.intro')}
                actions={
                    <ButtonLink variant="primary" href={createUrl}>
                        {t('users.activation.prepare')}
                    </ButtonLink>
                }
            />
            {runs.length === 0 ? (
                <EmptyState title={t('users.activation.none')}>{t('users.activation.none_text')}</EmptyState>
            ) : (
                <DataTable
                    cards
                    caption={t('users.activation.title')}
                    rows={runs}
                    rowKey={({ url, createdAt }) => `${url} ${createdAt}`}
                    columns={[
                        { key: 'name', header: t('users.unit'), cell: (run) => <AppLink href={run.url}>{run.name ?? t('users.activation.whole_university')}</AppLink> },
                        { key: 'audience', header: t('users.activation.audience'), cell: (run) => t(`users.activation.audience.${run.audience}`) },
                        {
                            key: 'activated',
                            header: t('users.activation.activated'),
                            cell: (run) => t('users.activation.progress', { done: number(run.activated), total: number(run.people) }),
                        },
                        { key: 'when', header: t('users.activation.prepared'), cell: (run) => deadline(run.createdAt) },
                        { key: 'by', header: t('users.activation.created_by'), cell: (run) => run.createdBy },
                    ]}
                />
            )}
            {total > perPage ? <Pagination page={page} perPage={perPage} total={total} hrefFor={(next) => `/admin/activations?page=${next}`} /> : null}
        </Stack>
    );
}
