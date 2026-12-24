import { useState, type ReactNode } from 'react';

import { Alert, Button, Row } from '@/ui';

import { FlagLegend } from './flags';
import { MarkDialog, type OpenMark } from './MarkDialog';
import type { GradebookRow, ItemPart } from './types';
import { useMarks, type Marks } from './useMarks';
import { useGradesT } from './words';

interface MarkPage {
    readonly marks: Marks;
    readonly open: (row: GradebookRow, column: ItemPart) => void;
    readonly paste: (column: ItemPart, firstRow: number, lines: readonly string[]) => void;
    /** What is saved and what is not. Goes above the marks. */
    readonly status: ReactNode;
    /** The legend, and the dialog of one mark. */
    readonly below: ReactNode;
}

/** What the gradebook and the page of one column do with marks. */
export function useMarkPage(courseId: number, rows: readonly GradebookRow[], columns: readonly ItemPart[], canEdit: boolean): MarkPage {
    const t = useGradesT();
    const marks = useMarks(courseId, rows);
    const [opened, setOpened] = useState<OpenMark | null>(null);
    const [notice, setNotice] = useState<string>();

    return {
        marks,
        open: (student, column) => {
            setOpened({ student, column: { id: column.id, title: column.title, maxPoints: column.item.maxPoints } });
        },
        paste: (column, firstRow, lines) => {
            if (lines.some((line) => line.includes('\t'))) {
                setNotice(t('grades.paste.one_column'));

                return;
            }

            const students = marks.rows.slice(firstRow);
            // An empty line keeps the mark: a gap in a sheet should not take marks away.
            const typed = lines.flatMap((line, index) => {
                const student = students[index];

                return student === undefined || line.trim() === '' ? [] : [{ userId: student.id, points: line.trim() }];
            });
            const left = lines.length - students.length;

            setNotice([t.plural('grades.paste.done', typed.length), ...(left > 0 ? [t.plural('grades.paste.left_out', left)] : [])].join(' '));

            if (typed.length > 0) {
                marks.save(column.id, typed);
            }
        },
        status: (
            <>
                {marks.lost === 0 ? null : (
                    <Alert tone="danger" title={t.plural('grades.marks.lost', marks.lost)}>
                        <Row>
                            {t('grades.marks.lost_text')}
                            <Button size="sm" onClick={marks.retry}>
                                {t('grades.try_again')}
                            </Button>
                        </Row>
                    </Alert>
                )}
                {notice === undefined ? null : <Alert title={notice} />}
                {canEdit ? (
                    <p className="k-note" role="status">
                        {marks.isSaving ? t('ui.saving') : t('grades.marks.hint')}
                    </p>
                ) : null}
            </>
        ),
        below: (
            <>
                <FlagLegend rows={marks.rows} columnIds={columns.map(({ id }) => id)} />
                {opened === null ? null : (
                    <MarkDialog
                        {...opened}
                        courseId={courseId}
                        canEdit={canEdit}
                        onClose={() => {
                            setOpened(null);
                        }}
                        onChanged={marks.take}
                    />
                )}
            </>
        ),
    };
}
