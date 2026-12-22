import { useState, type ReactNode } from 'react';

import { AISuggestion, Code, Columns, DataTable, FilterChips, gradeText, PageHeader, Pagination, Stack, StatusBadge, useToast, type Column, type Status } from '@/ui';

import { useSample, type TextKey } from '../text';

interface Student {
    readonly id: string;
    readonly name: TextKey;
    readonly quiz: number | null;
    readonly midterm: number | null;
    readonly status: Status;
}

const students: readonly Student[] = [
    { id: 'S-2024-0118', name: 'avin', quiz: 9.5, midterm: 24, status: 'graded' },
    { id: 'S-2024-0121', name: 'zana', quiz: 7, midterm: 19.5, status: 'submitted' },
    { id: 'S-2024-0134', name: 'lana', quiz: null, midterm: 27, status: 'missing' },
];

type Filter = 'all' | 'submitted';

export function Grades(): ReactNode {
    const s = useSample();
    const toast = useToast();
    const [filter, setFilter] = useState<Filter>('all');
    const [suggested, setSuggested] = useState(true);

    const columns: readonly [Column<Student>, ...Column<Student>[]] = [
        { key: 'name', header: s('student'), cell: (row) => s(row.name) },
        { key: 'id', header: s('studentId'), kind: 'id', cell: (row) => <Code>{row.id}</Code> },
        { key: 'quiz', header: `${s('quizzes')} /10`, kind: 'number', cell: (row) => gradeText(row.quiz) },
        { key: 'midterm', header: `${s('midterm')} /30`, kind: 'number', cell: (row) => gradeText(row.midterm) },
        { key: 'total', header: `${s('total')} /40`, kind: 'number', cell: (row) => gradeText(row.quiz === null ? row.midterm : row.quiz + (row.midterm ?? 0)) },
        { key: 'state', header: s('state'), cell: (row) => <StatusBadge status={row.status} /> },
    ];

    return (
        <Stack>
            <PageHeader title={s('grades')} meta={`CS 301 · ${s('databases')}`} />
            <FilterChips
                label={s('state')}
                value={filter}
                options={[
                    { value: 'all', label: s('all') },
                    { value: 'submitted', label: s('toGrade') },
                ]}
                onChange={setFilter}
            />
            <Columns
                side={
                    suggested ? (
                        <AISuggestion
                            score="7 / 10"
                            basis={s('aiBasis')}
                            acceptLabel={s('useScore')}
                            onAccept={() => {
                                setSuggested(false);
                                toast({ text: s('saved') });
                            }}
                            onEdit={() => undefined}
                            onDismiss={() => {
                                setSuggested(false);
                            }}
                        >
                            {s('aiText')}
                        </AISuggestion>
                    ) : null
                }
            >
                <Stack>
                    <DataTable
                        caption={`CS 301 · ${s('group')} A`}
                        columns={columns}
                        rows={students.filter((row) => filter === 'all' || row.status === filter)}
                        rowKey={(row) => row.id}
                    />
                    <Pagination page={3} perPage={20} total={186} hrefFor={() => '/grades'} />
                </Stack>
            </Columns>
        </Stack>
    );
}
