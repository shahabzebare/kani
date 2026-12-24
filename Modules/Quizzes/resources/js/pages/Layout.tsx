import { useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { plainNumber } from '@/lib/number';
import { Alert, AppLink, Badge, Button, ButtonLink, Card, Checkbox, CourseFrame, Dialog, EmptyState, IconButton, Row, Select, Stack, TextField } from '@/ui';

import { categoryOptions, PickQuestions } from '../components/PickQuestions';
import type { BankCategory, QuizPageProps, SlotRow } from '../components/types';
import { useQuizT } from '../components/words';

import '../components/exam.css';

type LayoutProps = QuizPageProps & {
    readonly slots: readonly SlotRow[];
    /** Goes up with every change, so that two teachers don't overwrite each other. */
    readonly version: number;
    readonly perPage: number;
    readonly isLocked: boolean;
    readonly categories: readonly BankCategory[];
};

type Draft = Omit<SlotRow, 'id' | 'maxMark'> & {
    readonly key: string;
    readonly id: number | null;
    readonly maxMark: string;
};

function drafts(slots: readonly SlotRow[]): readonly Draft[] {
    return slots.map((slot) => ({ ...slot, key: `slot-${slot.id}`, maxMark: String(slot.maxMark) }));
}

export default function Layout({ version, ...props }: LayoutProps): ReactNode {
    // The rows start again from what the server saved.
    return <Editor key={version} version={version} {...props} />;
}

function Editor({ course, item, slots, version, perPage, isLocked, categories }: LayoutProps): ReactNode {
    const t = useQuizT();
    const { number } = useFormat();
    const [adding, setAdding] = useState<'questions' | 'random' | null>(null);
    const [added, setAdded] = useState(0);
    const form = useForm<{ rows: readonly Draft[] }>({ rows: drafts(slots) });
    const errors: Readonly<Partial<Record<string, string>>> = form.errors;
    const { rows } = form.data;
    const total = rows.reduce((sum, { maxMark }) => sum + (Number(maxMark) || 0), 0);
    const isChanged = JSON.stringify(rows) !== JSON.stringify(drafts(slots));

    const change = (next: readonly Draft[]): void => {
        form.setData('rows', next);
    };
    const move = (index: number, by: 1 | -1): void => {
        const next = [...rows];
        next.splice(index + by, 0, ...next.splice(index, 1));
        change(next);
    };
    const add = (fresh: readonly Omit<Draft, 'key' | 'id'>[]): void => {
        change([...rows, ...fresh.map((row, index) => ({ ...row, id: null, key: `new-${added + index}` }))]);
        setAdded(added + fresh.length);
        setAdding(null);
    };

    return (
        <CourseFrame
            course={course}
            title={`${item.title}: ${t('quizzes.questions')}`}
            actions={
                <ButtonLink href={`/quizzes/${item.id}`} prefetch={false}>
                    {t('quizzes.receipt.back')}
                </ButtonLink>
            }
        >
            {isLocked ? <Alert icon="lock" title={t('quizzes.layout.locked')} /> : null}
            {errors['slots'] === undefined ? null : <Alert tone="danger" title={errors['slots']} />}
            {isLocked ? null : (
                <Row>
                    <Button
                        icon="plus"
                        onClick={() => {
                            setAdding('questions');
                        }}
                    >
                        {t('quizzes.layout.add')}
                    </Button>
                    <Button
                        icon="plus"
                        onClick={() => {
                            setAdding('random');
                        }}
                    >
                        {t('quizzes.layout.add_random')}
                    </Button>
                    <ButtonLink variant="ghost" href={`/courses/${course.id}/questions`}>
                        {t('quizzes.layout.bank')}
                    </ButtonLink>
                </Row>
            )}
            {rows.length === 0 ? (
                <EmptyState title={t('quizzes.problem.empty')}>{t('quizzes.layout.empty')}</EmptyState>
            ) : (
                <Card flush title={t.plural('quizzes.layout.total', rows.length, { marks: number(total, 3) })}>
                    <ol className="k-slots">
                        {rows.map((row, index) => (
                            <li key={row.key} className="k-slot">
                                <span className="k-slot__number">{index + 1}</span>
                                <span className="k-slot__name">
                                    {row.questionId === null ? (
                                        <span>{t(row.withSubcategories ? 'quizzes.layout.random_below' : 'quizzes.layout.random_from', { category: row.name })}</span>
                                    ) : (
                                        <AppLink href={`/questions/${row.questionId}`}>
                                            <bdi>{row.name}</bdi>
                                        </AppLink>
                                    )}
                                    <Row gap={2}>
                                        <span className="k-field__hint">{row.kind === null ? t('quizzes.random_question') : t(`question.kind.${row.kind}`)}</span>
                                        {row.isReady ? null : <Badge tone="warning">{t('status.draft')}</Badge>}
                                        {perPage > 1 && index % perPage === 0 ? <Badge>{t('quizzes.layout.page', { page: index / perPage + 1 })}</Badge> : null}
                                    </Row>
                                    {errors[`slots.${index}.maxMark`] === undefined ? null : <span className="k-field__error">{errors[`slots.${index}.maxMark`]}</span>}
                                </span>
                                <input
                                    className="k-input"
                                    dir="ltr"
                                    inputMode="decimal"
                                    aria-label={t('quizzes.layout.mark_of', { number: index + 1 })}
                                    value={row.maxMark}
                                    disabled={isLocked}
                                    onChange={(event) => {
                                        change(rows.with(index, { ...row, maxMark: plainNumber(event.target.value) }));
                                    }}
                                />
                                {isLocked ? null : (
                                    <Row gap={1}>
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            disabled={index === 0}
                                            aria-label={t('quizzes.layout.up', { number: index + 1 })}
                                            onClick={() => {
                                                move(index, -1);
                                            }}
                                        >
                                            ↑
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            disabled={index === rows.length - 1}
                                            aria-label={t('quizzes.layout.down', { number: index + 1 })}
                                            onClick={() => {
                                                move(index, 1);
                                            }}
                                        >
                                            ↓
                                        </Button>
                                        <IconButton
                                            icon="trash"
                                            label={t('quizzes.layout.remove', { number: index + 1 })}
                                            onClick={() => {
                                                change(rows.toSpliced(index, 1));
                                            }}
                                        />
                                    </Row>
                                )}
                            </li>
                        ))}
                    </ol>
                </Card>
            )}
            {isLocked ? null : (
                <Row>
                    <Button
                        variant="primary"
                        disabled={!isChanged}
                        busyLabel={form.processing && t('ui.saving')}
                        onClick={() => {
                            form.transform((data) => ({
                                version,
                                slots: data.rows.map(({ id, questionId, categoryId, withSubcategories, maxMark }) => ({ id, questionId, categoryId, withSubcategories, maxMark })),
                            }));
                            form.put(`/quizzes/${item.id}/questions`, { preserveScroll: true });
                        }}
                    >
                        {t('ui.save')}
                    </Button>
                    {isChanged ? <span className="k-field__hint">{t('quizzes.layout.unsaved')}</span> : null}
                </Row>
            )}
            {adding === 'questions' ? (
                <PickQuestions
                    courseId={course.id}
                    categories={categories}
                    taken={new Set(rows.flatMap(({ questionId }) => (questionId === null ? [] : [questionId])))}
                    onClose={() => {
                        setAdding(null);
                    }}
                    onPick={(questions) => {
                        add(
                            questions.map(({ id, name, kind, mark, isUsable }) => ({
                                questionId: id,
                                categoryId: null,
                                withSubcategories: false,
                                name,
                                kind,
                                isReady: isUsable,
                                maxMark: String(mark),
                            })),
                        );
                    }}
                />
            ) : null}
            {adding === 'random' ? (
                <AddRandom
                    categories={categories}
                    onClose={() => {
                        setAdding(null);
                    }}
                    onAdd={add}
                />
            ) : null}
        </CourseFrame>
    );
}

interface AddRandomProps {
    readonly categories: readonly BankCategory[];
    readonly onClose: () => void;
    readonly onAdd: (rows: readonly Omit<Draft, 'key' | 'id'>[]) => void;
}

/** The ready questions of a category, and of everything inside it if wanted. */
function readyIn(categories: readonly BankCategory[], id: number, isDeep: boolean): number {
    const own = categories.find((category) => category.id === id)?.ready ?? 0;

    return isDeep ? categories.filter(({ parentId }) => parentId === id).reduce((sum, child) => sum + readyIn(categories, child.id, true), own) : own;
}

function AddRandom({ categories, onClose, onAdd }: AddRandomProps): ReactNode {
    const t = useQuizT();
    const [id, setId] = useState(categories[0]?.id ?? 0);
    const [isDeep, setIsDeep] = useState(true);
    const [count, setCount] = useState('1');
    const [mark, setMark] = useState('1');
    const amount = Number(count);
    const ready = readyIn(categories, id, isDeep);
    const isValid = Number.isInteger(amount) && amount >= 1 && amount <= Math.min(100, ready) && Number(mark) >= 0 && mark !== '';

    return (
        <Dialog
            open
            title={t('quizzes.layout.add_random')}
            description={t('quizzes.layout.random_text')}
            onClose={onClose}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button
                        variant="primary"
                        disabled={!isValid}
                        onClick={() => {
                            const name = categories.find((category) => category.id === id)?.name ?? '';
                            onAdd(
                                Array.from({ length: amount }, () => ({ questionId: null, categoryId: id, withSubcategories: isDeep, name, kind: null, isReady: true, maxMark: mark })),
                            );
                        }}
                    >
                        {t('quizzes.layout.add_random_button')}
                    </Button>
                </>
            }
        >
            <Stack gap={4}>
                <Select
                    wide
                    label={t('quizzes.layout.category')}
                    hint={t.plural('quizzes.layout.ready', ready)}
                    value={id}
                    options={categoryOptions(categories)}
                    onChange={(event) => {
                        setId(Number(event.target.value));
                    }}
                />
                <Checkbox
                    label={t('quizzes.layout.with_below')}
                    checked={isDeep}
                    onChange={(event) => {
                        setIsDeep(event.target.checked);
                    }}
                />
                <TextField
                    dir="ltr"
                    inputMode="numeric"
                    label={t('quizzes.layout.how_many')}
                    value={count}
                    onChange={(event) => {
                        setCount(plainNumber(event.target.value));
                    }}
                />
                <TextField
                    dir="ltr"
                    inputMode="decimal"
                    label={t('quizzes.layout.mark_each')}
                    value={mark}
                    onChange={(event) => {
                        setMark(plainNumber(event.target.value));
                    }}
                />
            </Stack>
        </Dialog>
    );
}
