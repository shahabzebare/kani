import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { AppLink, Badge, Button, ButtonAnchor, ButtonLink, Card, CourseFrame, EmptyState, GroupSelect, Pagination, Row } from '@/ui';

import { Fraction } from '../components/Fraction';
import { MarkGrid } from '../components/MarkGrid';
import { root } from '../components/parts';
import { StudentSearch } from '../components/StudentSearch';
import { TotalsStatus } from '../components/TotalsStatus';
import { isItem, type Averages, type MarksPageProps, type Part } from '../components/types';
import { gradesUrl, listUrl, partUrl } from '../components/urls';
import { useIsWide } from '../components/useIsWide';
import { useMarkPage } from '../components/useMarkPage';
import { usePartActions } from '../components/usePartActions';
import { usePercent } from '../components/usePercent';
import { useGradesT } from '../components/words';

import '../components/gradebook.css';

type GradebookProps = MarksPageProps & {
    readonly canExport: boolean;
    /** Comes a moment after the page. */
    readonly averages?: Averages;
};

export default function Gradebook({ course, gradebook, rows, pages, filter, groups, canEdit, canExport, averages }: GradebookProps): ReactNode {
    const t = useGradesT();
    const percent = usePercent();
    const isWide = useIsWide();
    const page = useMarkPage(course.id, rows, gradebook.parts.filter(isItem), canEdit);
    const actions = usePartActions(course.id, gradebook);
    const top = root(gradebook);
    const parts = gradebook.parts.filter((part) => part !== top);
    const path = gradesUrl(course.id);
    const inGroup = { group: filter.group };
    const show = (changes: Partial<GradebookProps['filter']>): void => {
        router.visit(listUrl(path, { ...filter, ...changes }), { preserveState: true, preserveScroll: true });
    };
    const hasColumns = parts.some(isItem);

    const heading = (part: Part): ReactNode => (
        <span className="k-head">
            <span className="k-head__text">
                <span className="k-head__title">{isItem(part) ? <AppLink href={listUrl(partUrl(course.id, part), inGroup)}><bdi>{part.title}</bdi></AppLink> : <bdi>{part.title}</bdi>}</span>
                <span>
                    {isItem(part) ? <bdi dir="ltr">/ {part.item.maxPoints}</bdi> : null}
                    {isItem(part) ? ' · ' : null}
                    {percent(part.share)}
                </span>
                {part.item?.isLocked === true ? <span>{t('grades.locked')}</span> : null}
                {part.isShown ? null : <span>{t('grades.not_released')}</span>}
            </span>
            {canEdit ? actions.menu(part) : null}
        </span>
    );

    return (
        <CourseFrame
            course={course}
            tab="grades"
            meta={top.isShown ? null : <Badge icon="lock">{t('grades.not_released')}</Badge>}
            actions={
                <Row gap={2}>
                    <ButtonLink icon="settings" href={gradesUrl(course.id, '/setup')}>
                        {t('grades.setup')}
                    </ButtonLink>
                    <ButtonLink icon="clock" href={gradesUrl(course.id, '/history')}>
                        {t('grades.history.title')}
                    </ButtonLink>
                    {canExport ? (
                        <ButtonAnchor icon="download" href={listUrl(gradesUrl(course.id, '/export'), inGroup)}>
                            {t('grades.export')}
                        </ButtonAnchor>
                    ) : null}
                    {canEdit && hasColumns ? (
                        <Button variant="primary" onClick={actions.release}>
                            {t('grades.release')}
                        </Button>
                    ) : null}
                </Row>
            }
        >
            {actions.place}
            <TotalsStatus courseId={course.id} gradebook={gradebook} canEdit={canEdit} only={['gradebook', 'rows', 'averages']} />
            {hasColumns ? null : (
                <EmptyState
                    title={t('grades.empty')}
                    actions={
                        canEdit ? (
                            <Button variant="primary" icon="plus" onClick={actions.addColumn}>
                                {t('grades.column.new')}
                            </Button>
                        ) : undefined
                    }
                >
                    {t('grades.empty_text')}
                </EmptyState>
            )}
            {isWide || !hasColumns ? null : (
                <Card flush title={t('grades.columns')}>
                    <ul className="k-links">
                        {parts.filter(isItem).map((part) => (
                            <li key={part.id}>
                                <AppLink className="k-links__row" href={listUrl(partUrl(course.id, part), inGroup)}>
                                    <span className="k-links__text">
                                        <strong>
                                            <bdi>{part.title}</bdi>
                                        </strong>
                                        <span className="k-note">
                                            {t('grades.of_course', { percent: percent(part.share) })}
                                            {part.isShown ? null : ` · ${t('grades.not_released')}`}
                                        </span>
                                    </span>
                                    <span className="k-links__value">
                                        <Fraction points={averages?.items[part.id] ?? '–'} max={part.item.maxPoints} />
                                        <span className="k-note">{t('grades.average')}</span>
                                    </span>
                                </AppLink>
                            </li>
                        ))}
                    </ul>
                </Card>
            )}
            <div className="k-tool">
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
            {rows.length === 0 ? <EmptyState title={t('grades.no_students')}>{t('grades.no_students_text')}</EmptyState> : null}
            {rows.length > 0 && !isWide ? (
                <Card flush title={t('grades.students')}>
                    <ul className="k-links">
                        {page.marks.rows.map((row) => (
                            <li key={row.id}>
                                <AppLink className="k-links__row" href={gradesUrl(course.id, `/students/${row.id}`)}>
                                    <span className="k-links__text">
                                        <strong>
                                            <bdi>{row.name}</bdi>
                                        </strong>
                                        {row.studentNumber === null ? null : (
                                            <bdi dir="ltr" className="k-student__number">
                                                {row.studentNumber}
                                            </bdi>
                                        )}
                                    </span>
                                    <span className="k-links__value">
                                        <strong>{percent(row.running)}</strong>
                                        {row.letter === null ? null : <span className="k-note">{row.letter}</span>}
                                    </span>
                                </AppLink>
                            </li>
                        ))}
                    </ul>
                </Card>
            ) : null}
            {rows.length > 0 && isWide && hasColumns ? (
                <>
                    {page.status}
                    <MarkGrid
                        caption={t('grades.caption', { max: gradebook.maxPoints })}
                        parts={parts}
                        marks={page.marks}
                        canEdit={canEdit}
                        decimals={gradebook.displayDecimals}
                        totals={{ rootId: top.id, averages }}
                        heading={heading}
                        nameFor={(row) => <AppLink href={gradesUrl(course.id, `/students/${row.id}`)}>{row.name}</AppLink>}
                        onOpen={page.open}
                        onPaste={page.paste}
                    />
                    {page.below}
                </>
            ) : null}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(number) => listUrl(path, { ...filter, page: number })} /> : null}
        </CourseFrame>
    );
}
