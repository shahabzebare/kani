import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Alert, AppLink, ButtonLink, CourseFrame, EmptyState, GroupSelect, Pagination, Row, Select } from '@/ui';

import { MarkGrid } from '../components/MarkGrid';
import { PartStatus } from '../components/PartStatus';
import { StudentSearch } from '../components/StudentSearch';
import { isItem, type MarksPageProps } from '../components/types';
import { gradesUrl, listUrl, partUrl } from '../components/urls';
import { useMarkPage } from '../components/useMarkPage';
import { usePartActions } from '../components/usePartActions';
import { useGradesT } from '../components/words';

import '../components/gradebook.css';

/** One column with every student: the gradebook for phones, and for typing in a pile of papers. */
export default function Column({ course, gradebook, columnId, rows, pages, filter, groups, canEdit }: MarksPageProps & { readonly columnId: number }): ReactNode {
    const t = useGradesT();
    const columns = gradebook.parts.filter(isItem);
    const place = columns.findIndex(({ id }) => id === columnId);
    const column = columns[place];
    const page = useMarkPage(course.id, rows, column === undefined ? [] : [column], canEdit);
    const actions = usePartActions(course.id, gradebook);

    if (column === undefined) {
        return null;
    }

    const path = partUrl(course.id, column);
    const inGroup = { group: filter.group };
    const show = (changes: Partial<MarksPageProps['filter']>): void => {
        router.visit(listUrl(path, { ...filter, ...changes }), { preserveState: true, preserveScroll: true });
    };
    const [previous, next] = [columns[place - 1], columns[place + 1]];

    return (
        <CourseFrame course={course} title={column.title} actions={canEdit ? actions.menu(column) : null} meta={<PartStatus part={column} />}>
            {actions.place}
            <div className="k-tool">
                <Select
                    label={t('grades.column')}
                    value={String(column.id)}
                    options={columns.map(({ id, title }) => ({ value: String(id), label: title }))}
                    onChange={(event) => {
                        router.visit(listUrl(gradesUrl(course.id, `/columns/${event.target.value}`), inGroup));
                    }}
                />
                <GroupSelect
                    picker={groups}
                    onChange={(group) => {
                        show({ group });
                    }}
                />
                <StudentSearch
                    value={filter.search ?? ''}
                    onSearch={(search) => {
                        show({ search });
                    }}
                />
            </div>
            {column.item.isManual ? null : <Alert title={t('grades.from_activity_text')} />}
            {column.item.isLocked ? <Alert icon="lock" title={t('grades.error.column_locked')} /> : null}
            {rows.length === 0 ? (
                <EmptyState title={t('grades.no_students')}>{t('grades.no_students_text')}</EmptyState>
            ) : (
                <>
                    {column.item.isManual && !column.item.isLocked ? page.status : null}
                    <MarkGrid
                        caption={t('grades.mark_out_of', { max: column.item.maxPoints })}
                        parts={[column]}
                        marks={page.marks}
                        canEdit={canEdit}
                        decimals={gradebook.displayDecimals}
                        heading={() => <bdi dir="ltr">/ {column.item.maxPoints}</bdi>}
                        nameFor={(row) => <AppLink href={gradesUrl(course.id, `/students/${row.id}`)}>{row.name}</AppLink>}
                        onOpen={page.open}
                        onPaste={page.paste}
                    />
                    {page.below}
                </>
            )}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(number) => listUrl(path, { ...filter, page: number })} /> : null}
            <Row between>
                {previous === undefined ? <span /> : <ButtonLink href={listUrl(partUrl(course.id, previous), inGroup)}>{t('grades.previous_column')}</ButtonLink>}
                {next === undefined ? null : <ButtonLink href={listUrl(partUrl(course.id, next), inGroup)}>{t('grades.next_column')}</ButtonLink>}
            </Row>
        </CourseFrame>
    );
}
