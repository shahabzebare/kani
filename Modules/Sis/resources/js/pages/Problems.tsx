import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { AppLink, Button, Code, DataTable, EmptyState, FilterChips, Pagination, Select, Stack } from '@/ui';

import type en from '../../../lang/en.json';

import { SisFrame } from '../components/SisFrame';
import { listUrl, type Pages, type SyncEntity } from '../components/types';
import { fieldName, useSisT, type SisWords } from '../components/words';

const path = '/admin/student-system/problems';

type ProblemText = Extract<keyof typeof en, `sis.problem.${string}`>;
type ProblemCode = ProblemText extends `sis.problem.${infer Code}` ? Code : never;

/** ProblemRowData on the server. */
interface Problem {
    readonly id: number;
    readonly code: ProblemCode;
    readonly entity: SyncEntity;
    readonly externalId: string;
    readonly details: Readonly<Record<string, string>>;
    readonly name: string | null;
    readonly url: string | null;
    readonly firstSeenAt: string;
}

interface ProblemsProps {
    readonly problems: readonly Problem[];
    readonly pages: Pages;
    readonly filter: { readonly code: ProblemCode | null; readonly ignored: boolean };
    /** The kinds there are now. */
    readonly codes: readonly ProblemCode[];
    readonly canConfigure: boolean;
}

/** The server gives values, such as a number or a list of columns. The sentence is ours. */
function problemText(t: SisWords, { code, details }: Problem): string {
    const { field = '', fields = '' } = details;
    const names = fields.split(', ').map((column) => fieldName(t, column));

    return t(`sis.problem.${code}`, { ...details, field: fieldName(t, field), fields: [...new Set(names)].join(' · ') });
}

/** A short text without its values, for the list to choose from. */
function kindText(t: SisWords, code: ProblemCode): string {
    return t(`sis.problem.${code}`, { unit: '…', code: '…', parent: '…', number: '…', term: '…', course: '…', role: '…', field: '…', fields: '…' });
}

export default function Problems({ problems, pages, filter, codes, canConfigure }: ProblemsProps): ReactNode {
    const t = useSisT();
    const { date } = useFormat();
    const address = (query: Readonly<Record<string, string | number | null>>): string =>
        listUrl(path, { code: filter.code, ignored: filter.ignored ? 1 : null, ...query });
    const show = (query: Readonly<Record<string, string | number | null>>): void => {
        router.visit(address(query), { preserveState: true, preserveScroll: true });
    };

    return (
        <SisFrame tab="problems" canConfigure={canConfigure}>
            <p>{t('sis.problems_hint')}</p>
            <Stack gap={3}>
                <FilterChips
                    label={t('sis.status')}
                    value={filter.ignored ? 'ignored' : 'open'}
                    options={(['open', 'ignored'] as const).map((value) => ({ value, label: t(`sis.problem_filter.${value}`) }))}
                    onChange={(value) => {
                        show({ code: null, ignored: value === 'ignored' ? 1 : null });
                    }}
                />
                {codes.length < 2 ? null : (
                    <Select
                        wide
                        label={t('sis.problem_kind')}
                        value={filter.code ?? ''}
                        options={[{ value: '', label: t('sis.all_kinds') }, ...codes.map((value) => ({ value, label: kindText(t, value) }))]}
                        onChange={(event) => {
                            show({ code: event.target.value });
                        }}
                    />
                )}
            </Stack>
            {problems.length === 0 ? (
                <EmptyState title={t('sis.no_problems')}>{t('sis.no_problems_text')}</EmptyState>
            ) : (
                <DataTable
                    cards
                    caption={t('sis.tab.problems')}
                    rows={problems}
                    rowKey={({ id }) => id}
                    columns={[
                        {
                            key: 'about',
                            header: t('sis.about'),
                            cell: ({ name, externalId, url }) => {
                                const text = name ?? externalId;

                                return url === null ? text : <AppLink href={url}>{text}</AppLink>;
                            },
                        },
                        { key: 'problem', header: t('sis.problem'), cell: (problem) => problemText(t, problem) },
                        { key: 'entity', header: t('sis.what'), cell: ({ entity }) => t(`sis.entity.${entity}`) },
                        { key: 'id', header: t('sis.title'), cell: ({ externalId }) => <Code>{externalId}</Code> },
                        { key: 'since', header: t('sis.since'), cell: ({ firstSeenAt }) => date(firstSeenAt) },
                        {
                            key: 'action',
                            header: '',
                            cell: ({ id }) => (
                                <Button
                                    size="sm"
                                    onClick={() => {
                                        router.put(`${path}/${id}`, { ignored: !filter.ignored }, { preserveScroll: true });
                                    }}
                                >
                                    {t(filter.ignored ? 'sis.unignore' : 'sis.ignore')}
                                </Button>
                            ),
                        },
                    ]}
                />
            )}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => address({ page })} /> : null}
        </SisFrame>
    );
}
