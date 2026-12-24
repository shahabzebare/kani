import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Button, ButtonLink, Card, CourseFrame, EmptyState, FilterChips, Row, Select, Stack, type CourseHeader } from '@/ui';

import { HistoryList } from '../components/HistoryList';
import type { HistoryLine } from '../components/types';
import { gradesUrl, listUrl } from '../components/urls';
import { useGradesT } from '../components/words';

interface HistoryProps {
    readonly course: CourseHeader;
    readonly lines: readonly HistoryLine[];
    /** Send it as `from` for the lines before these. Null when there are none. */
    readonly older: number | null;
    readonly isFirst: boolean;
    readonly filter: { readonly student: number | null; readonly column: number | null; readonly revised: boolean };
    /** The name of the chosen student. */
    readonly student: string | null;
    readonly columns: readonly { readonly id: number; readonly title: string }[];
}

export default function History({ course, lines, older, isFirst, filter, student, columns }: HistoryProps): ReactNode {
    const t = useGradesT();
    const path = gradesUrl(course.id, '/history');
    const show = (changes: Partial<HistoryProps['filter']>): void => {
        router.visit(listUrl(path, { ...filter, ...changes }), { preserveState: true, preserveScroll: true });
    };

    return (
        <CourseFrame course={course} title={t('grades.history.title')}>
            <Stack gap={4}>
                {student === null ? null : (
                    <Row>
                        <strong>{student}</strong>
                        <Button
                            size="sm"
                            icon="close"
                            onClick={() => {
                                show({ student: null });
                            }}
                        >
                            {t('grades.history.all_students')}
                        </Button>
                    </Row>
                )}
                <Select
                    label={t('grades.column')}
                    value={String(filter.column ?? '')}
                    options={[{ value: '', label: t('grades.history.all_columns') }, ...columns.map(({ id, title }) => ({ value: String(id), label: title }))]}
                    onChange={(event) => {
                        show({ column: event.target.value === '' ? null : Number(event.target.value) });
                    }}
                />
                <FilterChips
                    label={t('grades.history.show')}
                    value={filter.revised ? 'revised' : 'all'}
                    options={[
                        { value: 'all', label: t('grades.history.everything') },
                        { value: 'revised', label: t('grades.history.revised') },
                    ]}
                    onChange={(value) => {
                        show({ revised: value === 'revised' });
                    }}
                />
            </Stack>
            {lines.length === 0 ? (
                <EmptyState title={t('grades.history.none')}>{t('grades.history.none_text')}</EmptyState>
            ) : (
                <Card title={t('grades.history.changes')}>
                    <HistoryList lines={lines} />
                </Card>
            )}
            <Row between>
                {isFirst ? <span /> : <ButtonLink href={listUrl(path, filter)}>{t('grades.history.newest')}</ButtonLink>}
                {older === null ? null : <ButtonLink href={listUrl(path, { ...filter, from: older })}>{t('grades.history.older')}</ButtonLink>}
            </Row>
        </CourseFrame>
    );
}
