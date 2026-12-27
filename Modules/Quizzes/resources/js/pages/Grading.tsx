import { router } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { ButtonLink, Code, CourseFrame, EmptyState, FilterChips, GroupSelect, Pagination, Row, Select, type GroupPicker } from '@/ui';

import { MarkForm } from '../components/MarkForm';
import { ReviewedQuestion } from '../components/ReviewedQuestion';
import type { Pages, QuizPageProps, ReviewQuestion } from '../components/types';
import { useQuizT } from '../components/words';
import { listUrl } from '../listUrl';

type GradingProps = QuizPageProps & {
    /** GradingSlotData */
    readonly slots: readonly { readonly slotId: number; readonly number: number; readonly name: string; readonly waiting: number; readonly total: number }[];
    readonly slotId: number;
    readonly isAll: boolean;
    /** GradingAnswerData */
    readonly answers: readonly { readonly attemptId: number; readonly name: string | null; readonly code: string; readonly answer: ReviewQuestion }[];
    readonly pages: Pages;
    readonly groups: GroupPicker;
};

/** One question after the other for the whole class, which is quicker and fairer than one student after the other. */
export default function Grading({ course, item, slots, slotId, isAll, answers, pages, groups }: GradingProps): ReactNode {
    const t = useQuizT();
    const address = `/quizzes/${item.id}/grading`;
    const urlFor = (slot: number, all: boolean, page = 1): string => listUrl(address, { slot, all: all ? 1 : null, group: groups.selected, page });

    return (
        <CourseFrame
            course={course}
            title={`${item.title}: ${t('quizzes.grading.title')}`}
            actions={
                <ButtonLink href={`/quizzes/${item.id}`} prefetch={false}>
                    {t('quizzes.receipt.back')}
                </ButtonLink>
            }
        >
            <GroupSelect
                picker={groups}
                onChange={(group) => {
                    router.visit(listUrl(address, { slot: slotId, all: isAll ? 1 : null, group }));
                }}
            />
            {slots.length === 0 ? (
                <EmptyState title={t('quizzes.grading.nothing')}>{t('quizzes.grading.nothing_text')}</EmptyState>
            ) : (
                <>
                    <Row fields>
                        <Select
                            label={t('quizzes.grading.question')}
                            value={slotId}
                            options={slots.map((slot) => ({
                                value: String(slot.slotId),
                                label: t('quizzes.grading.option', { number: slot.number, name: slot.name, waiting: slot.waiting, total: slot.total }),
                            }))}
                            onChange={(event) => {
                                router.visit(urlFor(Number(event.target.value), isAll));
                            }}
                        />
                        <FilterChips
                            label={t('quizzes.grading.show')}
                            value={isAll ? 'all' : 'waiting'}
                            options={[
                                { value: 'waiting', label: t('quizzes.grading.waiting') },
                                { value: 'all', label: t('quizzes.grading.all') },
                            ]}
                            onChange={(value) => {
                                router.visit(urlFor(slotId, value === 'all'));
                            }}
                        />
                    </Row>
                    {answers.length === 0 ? <EmptyState title={t('quizzes.grading.done')}>{t('quizzes.grading.done_text')}</EmptyState> : null}
                    {answers.map(({ attemptId, name, code, answer }) => (
                        <section key={attemptId} className="k-stack" aria-label={name ?? code}>
                            <h2 className="k-card__title">{name === null ? <Code>{code}</Code> : <bdi>{name}</bdi>}</h2>
                            <ReviewedQuestion reviewed={answer} total={null}>
                                <MarkForm key={answer.revision} attemptId={attemptId} reviewed={answer} />
                            </ReviewedQuestion>
                        </section>
                    ))}
                    {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => urlFor(slotId, isAll, page)} /> : null}
                </>
            )}
        </CourseFrame>
    );
}
