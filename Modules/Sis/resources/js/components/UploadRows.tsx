import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { AppLink, Badge, Code, DataTable, EmptyState, FilterChips, Pagination } from '@/ui';

import { listUrl, type Pages } from './types';
import { rowStatuses, rowTones, uploadFields, type RowStatus, type UploadNote, type UploadRow } from './uploadTypes';
import { useSisT, valueText, type SisWords } from './words';

export interface UploadRowsProps {
    readonly rows: readonly UploadRow[];
    readonly pages: Pages;
    readonly counts: Readonly<Partial<Record<RowStatus, number>>>;
    /** How many rows count but have a note. */
    readonly warnings: number;
    /** The filter: a status or "warnings". */
    readonly show: string | null;
}

function fieldText(t: SisWords, name: string): string {
    const field = uploadFields.find((value) => value === name);

    return field === undefined ? name : t(`sis.upload.field.${field}`);
}

/** The server gives values, such as a number or the names of columns. The sentence is ours. */
function noteText(t: SisWords, { code, params }: UploadNote): string {
    const { field = '', fields = '', status = '' } = params;
    const names = fields.split(', ').map((name) => fieldText(t, name));

    return t(`sis.upload.note.${code}`, { ...params, field: fieldText(t, field), fields: names.join(' · '), status: valueText(t, 'status', status) });
}

/** Every row of the file, with what happens to it and why. */
export function UploadRows({ address, rows, pages, counts, warnings, show }: UploadRowsProps & { readonly address: string }): ReactNode {
    const t = useSisT();
    const { number } = useFormat();
    const labels = [
        ...rowStatuses.map((value) => ({ value, name: t(`sis.upload.row.${value}`), count: counts[value] ?? 0 })),
        { value: 'warnings', name: t('sis.upload.show_warnings'), count: warnings },
    ];

    return (
        <>
            <FilterChips
                label={t('sis.upload.show')}
                value={show ?? 'all'}
                options={[
                    { value: 'all', label: t('sis.upload.show_all') },
                    ...labels.filter(({ count }) => count > 0).map(({ value, name, count }) => ({ value, label: `${name} (${number(count)})` })),
                ]}
                onChange={(value) => {
                    router.visit(listUrl(address, { show: value === 'all' ? null : value }), { preserveState: true, preserveScroll: true });
                }}
            />
            {rows.length === 0 ? (
                <EmptyState title={t('sis.upload.none')}>{t('sis.upload.none_text')}</EmptyState>
            ) : (
                <DataTable
                    cards
                    caption={t('sis.upload.title')}
                    rows={rows}
                    rowKey={({ row }) => row}
                    columns={[
                        {
                            key: 'person',
                            header: t('sis.upload.column.person'),
                            cell: ({ name, url }) => {
                                const text = <bdi>{name === '' ? t('sis.upload.no_name') : name}</bdi>;

                                return url === null ? text : <AppLink href={url}>{text}</AppLink>;
                            },
                        },
                        { key: 'row', header: t('sis.upload.column.row'), kind: 'number', cell: ({ row }) => number(row) },
                        { key: 'number', header: t('sis.upload.column.number'), cell: (row) => (row.number === '' ? '—' : <Code>{row.number}</Code>) },
                        { key: 'unit', header: t('sis.upload.column.unit'), cell: ({ unit }) => (unit === null ? '—' : <bdi>{unit}</bdi>) },
                        {
                            key: 'result',
                            header: t('sis.upload.column.result'),
                            cell: ({ status }) => (status === null ? null : <Badge tone={rowTones[status]}>{t(`sis.upload.row.${status}`)}</Badge>),
                        },
                        { key: 'notes', header: t('sis.upload.column.notes'), cell: (row) => <Notes row={row} /> },
                    ]}
                />
            )}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(address, { show, page })} /> : null}
        </>
    );
}

/** What is wrong or changes. The numbers and names of a new person are in the other columns already. */
function Notes({ row: { status, changes, notes } }: { readonly row: UploadRow }): ReactNode {
    const t = useSisT();
    const shown = status === 'update' || status === 'updated' ? changes : [];

    return shown.length + notes.length === 0 ? null : (
        <ul className="k-upload__cell">
            {notes.map((note) => (
                <li key={note.code + Object.values(note.params).join(' ')}>{noteText(t, note)}</li>
            ))}
            {shown.map(({ field, before, after }) => (
                <li key={field}>
                    {fieldText(t, field)}: <bdi>{after}</bdi>
                    {before === null || before === '' ? null : (
                        <span className="k-field__hint">
                            {' '}
                            (<bdi>{t('sis.upload.was', { value: before })}</bdi>)
                        </span>
                    )}
                </li>
            ))}
        </ul>
    );
}
