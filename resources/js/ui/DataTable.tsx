import type { ReactNode } from 'react';

import { cx } from '@/lib/cx';

import './data-table.css';

export interface Column<Row> {
    readonly key: string;
    /** Name the item and its maximum when space allows: "Midterm /30". */
    readonly header: ReactNode;
    /** `number` aligns to the end with even digits; `id` is monospaced and muted. */
    readonly kind?: 'text' | 'number' | 'id';
    readonly cell: (row: Row) => ReactNode;
}

interface DataTableProps<Row> {
    /** Says what the table holds: "CS 201 · Group A · points out of 60". */
    readonly caption: string;
    /** The first column names the row and stays in place while the table scrolls. */
    readonly columns: readonly [Column<Row>, ...Column<Row>[]];
    readonly rows: readonly Row[];
    readonly rowKey: (row: Row) => string | number;
    /** On phones each row becomes a card, so nothing scrolls sideways. For lists of things, not for grades. */
    readonly cards?: boolean;
}

function cellClass(kind: Column<never>['kind']): string | undefined {
    return cx(kind === 'number' && 'k-num', kind === 'id' && 'k-id') || undefined;
}

export function DataTable<Row>({ caption, columns, rows, rowKey, cards = false }: DataTableProps<Row>): ReactNode {
    const [first, ...rest] = columns;

    return (
        // Focusable so that keyboard users can scroll it.
        // oxlint-disable-next-line jsx-a11y/no-noninteractive-tabindex
        <section className={cx('k-table-wrap', cards && 'k-table-wrap--cards')} aria-label={caption} tabIndex={0}>
            <table className="k-table">
                <caption>{caption}</caption>
                <thead>
                    <tr>
                        {columns.map((column) => (
                            <th key={column.key} scope="col" className={cellClass(column.kind)}>
                                {column.header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr key={rowKey(row)}>
                            <th scope="row">{first.cell(row)}</th>
                            {rest.map((column) => (
                                <td key={column.key} className={cellClass(column.kind)} data-label={typeof column.header === 'string' ? column.header : undefined}>
                                    {column.cell(row)}
                                </td>
                            ))}
                        </tr>
                    ))}
                </tbody>
            </table>
        </section>
    );
}

/** A missing grade is a dash, never 0. */
export function gradeText(points: number | null): string {
    return points === null ? '—' : String(points);
}
