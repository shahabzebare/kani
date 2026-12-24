import type { ReactNode } from 'react';

import { cx } from '@/lib/cx';
import { Avatar, Icon } from '@/ui';

import { Flags, markText } from './flags';
import { MarkField } from './MarkField';
import { isItem, type Averages, type Cell, type GradebookRow, type ItemPart, type Part } from './types';
import { usePercent } from './usePercent';
import type { Marks } from './useMarks';
import { useGradesT } from './words';

import './gradebook.css';

interface MarkGridProps {
    readonly caption: string;
    readonly parts: readonly Part[];
    readonly marks: Marks;
    readonly canEdit: boolean;
    readonly decimals: number;
    /** Adds the course total, and the averages under it. */
    readonly totals?: { readonly rootId: number; readonly averages: Averages | undefined } | undefined;
    readonly heading: (part: Part) => ReactNode;
    readonly nameFor: (row: GradebookRow) => ReactNode;
    readonly onOpen: (row: GradebookRow, column: ItemPart) => void;
    readonly onPaste: (column: ItemPart, firstRow: number, lines: readonly string[]) => void;
}

const noMark: Cell = { points: null, version: 0, flags: [] };

/** The students and their marks. Columns made by hand are typed in place, as in a spreadsheet. */
export function MarkGrid({ caption, parts, marks, canEdit, decimals, totals, heading, nameFor, onOpen, onPaste }: MarkGridProps): ReactNode {
    const t = useGradesT();
    const percent = usePercent(decimals);

    const cellFor = (row: GradebookRow, column: ItemPart, index: number): ReactNode => {
        const cell = row.cells[column.id] ?? noMark;
        const label = t('grades.mark_of', { student: row.name, column: column.title });
        const isTyped = canEdit && column.item.isManual && !column.item.isLocked;

        return isTyped ? (
            <span className="k-mark-cell">
                <button
                    type="button"
                    className={cx('k-mark-more', cell.flags.length === 0 && 'k-mark-more--quiet')}
                    aria-label={t('grades.mark_details', { name: label })}
                    onClick={() => {
                        onOpen(row, column);
                    }}
                >
                    {cell.flags.length === 0 ? <Icon name="more" size="sm" /> : <Flags flags={cell.flags} />}
                </button>
                <MarkField
                    label={label}
                    columnId={column.id}
                    points={cell.flags.includes('absent') ? null : cell.points}
                    draft={marks.draft(column.id, row.id)}
                    onSave={(points) => {
                        marks.save(column.id, [{ userId: row.id, points }]);
                    }}
                    onPasteLines={(lines) => {
                        onPaste(column, index, lines);
                    }}
                />
            </span>
        ) : (
            <button
                type="button"
                className="k-mark"
                onClick={() => {
                    onOpen(row, column);
                }}
            >
                <span className="k-visually-hidden">{label}</span>
                <Flags flags={cell.flags} />
                <span className={cx(cell.flags.includes('excluded') && 'k-mark--out', cell.flags.includes('dropped') && 'k-mark--out')}>{markText(cell)}</span>
            </button>
        );
    };

    return (
        // Focusable so that keyboard users can scroll it.
        // oxlint-disable-next-line jsx-a11y/no-noninteractive-tabindex
        <section className="k-table-wrap k-marks" aria-label={caption} tabIndex={0}>
            <table className="k-table">
                <caption>{caption}</caption>
                <thead>
                    <tr>
                        <th scope="col">{t('grades.student')}</th>
                        {parts.map((part) => (
                            <th key={`${part.type}${part.id}`} scope="col" className={cx('k-num', !isItem(part) && 'k-marks__sum')}>
                                {heading(part)}
                            </th>
                        ))}
                        {totals === undefined ? null : (
                            <>
                                <th scope="col" className="k-num k-marks__sum">
                                    {t('grades.total_so_far')}
                                </th>
                                <th scope="col" className="k-num k-marks__sum">
                                    {t('grades.official_total')}
                                </th>
                            </>
                        )}
                    </tr>
                </thead>
                <tbody>
                    {marks.rows.map((row, index) => (
                        <tr key={row.id}>
                            <th scope="row">
                                <span className="k-student">
                                    <Avatar name={row.name} initials={row.initials} size="sm" />
                                    <span>
                                        {nameFor(row)}
                                        {row.studentNumber === null ? null : (
                                            <bdi dir="ltr" className="k-student__number">
                                                {row.studentNumber}
                                            </bdi>
                                        )}
                                    </span>
                                </span>
                            </th>
                            {parts.map((part) => (
                                <td key={`${part.type}${part.id}`} className={cx('k-num', !isItem(part) && 'k-marks__sum')}>
                                    {isItem(part) ? cellFor(row, part, index) : percent(row.categories[part.id])}
                                </td>
                            ))}
                            {totals === undefined ? null : (
                                <>
                                    <td className="k-num k-marks__sum">
                                        <strong>{percent(row.running)}</strong>
                                    </td>
                                    <td className="k-num k-marks__sum">
                                        {percent(row.official)}
                                        {row.letter === null ? null : <span className="k-letter">{row.letter}</span>}
                                    </td>
                                </>
                            )}
                        </tr>
                    ))}
                </tbody>
                {totals?.averages === undefined ? null : (
                    <tfoot>
                        <tr>
                            <th scope="row">{t('grades.class_average')}</th>
                            {parts.map((part) => (
                                <td key={`${part.type}${part.id}`} className={cx('k-num', !isItem(part) && 'k-marks__sum')}>
                                    {isItem(part) ? (totals.averages?.items[part.id] ?? '–') : percent(totals.averages?.categories[part.id])}
                                </td>
                            ))}
                            <td className="k-num k-marks__sum">{percent(totals.averages.categories[totals.rootId])}</td>
                            <td className="k-num k-marks__sum">–</td>
                        </tr>
                    </tfoot>
                )}
            </table>
        </section>
    );
}
