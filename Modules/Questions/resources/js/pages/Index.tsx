import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import {
    AppLink,
    Badge,
    Button,
    ButtonLink,
    Card,
    Columns,
    ConfirmDialog,
    CourseFrame,
    cssVars,
    DataTable,
    Dialog,
    EmptyState,
    FilterChips,
    Form,
    Menu,
    Pagination,
    Row,
    Select,
    TextField,
    type Column,
    type CourseHeader,
    type QuestionKind,
} from '@/ui';

import { CategoryDialog, DeleteCategory } from '../components/CategoryDialog';
import { categoryOptions, questionKinds, statusTones, type BankCategory, type QuestionRow, type VersionStatus } from '../components/types';
import { useQuestionT } from '../components/words';
import { listUrl } from '../listUrl';

import '../components/questions.css';

interface IndexProps {
    readonly course: CourseHeader;
    readonly categories: readonly BankCategory[];
    readonly questions: readonly QuestionRow[];
    readonly pages: { readonly page: number; readonly perPage: number; readonly total: number };
    readonly filter: {
        readonly category: number | null;
        readonly kind: QuestionKind | null;
        readonly status: VersionStatus | null;
        readonly search: string | null;
    };
    readonly canChange: boolean;
}

type Open =
    | { readonly name: 'new' | 'move' | 'delete' }
    | { readonly name: 'category'; readonly category: BankCategory | null; readonly parentId: number | null }
    | { readonly name: 'delete-category'; readonly category: BankCategory };

export default function Index({ course, categories, questions, pages, filter, canChange }: IndexProps): ReactNode {
    const t = useQuestionT();
    const { number, date } = useFormat();
    const [open, setOpen] = useState<Open | null>(null);
    const [ticked, setTicked] = useState<readonly number[]>([]);
    const [search, setSearch] = useState(filter.search ?? '');
    const address = `/courses/${course.id}/questions`;
    // Another page of the list drops the ticks nobody can see any more.
    const ids = ticked.filter((id) => questions.some((question) => question.id === id));
    const isFiltered = filter.kind !== null || filter.status !== null || filter.search !== null || filter.category !== null;

    const close = (): void => {
        setOpen(null);
    };
    const show = (changes: Readonly<Record<string, string | number | null>>): void => {
        router.visit(listUrl(address, { ...filter, page: 1, ...changes }), { preserveState: true, preserveScroll: true });
    };
    const done = {
        preserveScroll: true,
        onSuccess: () => {
            setTicked([]);
            close();
        },
    };

    const columns: readonly [Column<QuestionRow>, ...Column<QuestionRow>[]] = [
        {
            key: 'name',
            header: t('questions.question'),
            cell: ({ id, name, tags }) => (
                <span className="k-bank__name">
                    {canChange ? (
                        <label className="k-choice">
                            <input
                                type="checkbox"
                                aria-label={t('questions.tick', { name })}
                                checked={ids.includes(id)}
                                onChange={(event) => {
                                    setTicked(event.target.checked ? [...ids, id] : ids.filter((other) => other !== id));
                                }}
                            />
                        </label>
                    ) : null}
                    <span>
                        <AppLink href={`/questions/${id}`}>
                            <bdi>{name}</bdi>
                        </AppLink>{' '}
                        {tags.map((tag) => (
                            <Badge key={tag}>{tag}</Badge>
                        ))}
                    </span>
                </span>
            ),
        },
        { key: 'kind', header: t('questions.form.kind'), cell: ({ kind }) => t(`question.kind.${kind}`) },
        {
            key: 'status',
            header: t('questions.form.status'),
            cell: ({ status, source }) => (
                <Row gap={2}>
                    <Badge tone={statusTones[status]}>{t(`questions.status.${status}`)}</Badge>
                    {source === 'ai_draft' && status === 'draft' ? <Badge icon="sparkle">{t('questions.from_ai')}</Badge> : null}
                </Row>
            ),
        },
        { key: 'mark', header: t('questions.form.mark'), kind: 'number', cell: ({ mark }) => number(mark, 3) },
        { key: 'uses', header: t('questions.uses_count'), kind: 'number', cell: ({ uses }) => number(uses) },
        { key: 'updated', header: t('questions.changed'), cell: ({ updatedAt }) => date(updatedAt) },
    ];

    return (
        <CourseFrame
            course={course}
            tab="questions"
            actions={
                canChange ? (
                    <Row>
                        <ButtonLink icon="upload" href={listUrl(`${address}/import`, { category: filter.category })}>
                            {t('questions.import.open')}
                        </ButtonLink>
                        <Button
                            icon="plus"
                            variant="primary"
                            onClick={() => {
                                setOpen({ name: 'new' });
                            }}
                        >
                            {t('questions.form.new')}
                        </Button>
                    </Row>
                ) : null
            }
        >
            <Columns side={<Categories address={address} categories={categories} chosen={filter.category} canChange={canChange} onOpen={setOpen} />}>
                <Form
                    onSubmit={() => {
                        show({ search: search.trim() });
                    }}
                >
                    <Row fields>
                        <TextField
                            type="search"
                            label={t('questions.find')}
                            maxLength={100}
                            value={search}
                            onChange={(event) => {
                                setSearch(event.target.value);
                            }}
                        />
                        <Select
                            label={t('questions.form.kind')}
                            value={filter.kind ?? ''}
                            options={[{ value: '', label: t('questions.every_kind') }, ...questionKinds.map((value) => ({ value, label: t(`question.kind.${value}`) }))]}
                            onChange={(event) => {
                                show({ kind: event.target.value });
                            }}
                        />
                        <Button type="submit" icon="search">
                            {t('ui.search')}
                        </Button>
                    </Row>
                </Form>
                <FilterChips
                    label={t('questions.form.status')}
                    value={filter.status ?? 'all'}
                    options={(['all', 'ready', 'draft', 'hidden'] as const).map((value) => ({ value, label: t(`questions.status.${value}`) }))}
                    onChange={(value) => {
                        show({ status: value === 'all' ? null : value });
                    }}
                />
                {ids.length === 0 ? null : (
                    <Row>
                        <strong>{t.plural('questions.ticked', ids.length)}</strong>
                        <Button
                            size="sm"
                            onClick={() => {
                                setOpen({ name: 'move' });
                            }}
                        >
                            {t('questions.move')}
                        </Button>
                        {(['ready', 'draft', 'hidden'] as const).map((status) => (
                            <Button
                                key={status}
                                size="sm"
                                onClick={() => {
                                    router.put(`${address}/status`, { ids, status }, done);
                                }}
                            >
                                {t(`questions.set.${status}`)}
                            </Button>
                        ))}
                        <Button
                            size="sm"
                            variant="danger"
                            onClick={() => {
                                setOpen({ name: 'delete' });
                            }}
                        >
                            {t('questions.delete')}
                        </Button>
                    </Row>
                )}
                {questions.length === 0 ? (
                    <EmptyState title={t('questions.empty')}>{t(isFiltered ? 'questions.empty_filter' : 'questions.empty_text')}</EmptyState>
                ) : (
                    <DataTable cards caption={t('questions.title')} columns={columns} rows={questions} rowKey={({ id }) => id} />
                )}
                {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(address, { ...filter, page })} /> : null}
            </Columns>
            {open?.name === 'new' ? (
                <Dialog open title={t('questions.form.new')} onClose={close} actions={<Button onClick={close}>{t('ui.cancel')}</Button>}>
                    <ul className="k-bank__tree">
                        {questionKinds.map((kind) => (
                            <li key={kind} className="k-bank__category">
                                <AppLink href={listUrl(`${address}/create`, { kind, category: filter.category })}>{t(`question.kind.${kind}`)}</AppLink>
                                <span className="k-field__hint">{t(`questions.kind_hint.${kind}`)}</span>
                            </li>
                        ))}
                    </ul>
                </Dialog>
            ) : null}
            {open?.name === 'move' ? (
                <Move
                    categories={categories}
                    onClose={close}
                    onMove={(categoryId) => {
                        router.put(`${address}/category`, { ids, categoryId }, done);
                    }}
                />
            ) : null}
            <ConfirmDialog
                open={open?.name === 'delete'}
                title={t.plural('questions.delete_title', ids.length)}
                description={t('questions.delete_text')}
                confirmLabel={t('questions.delete')}
                destructive
                onClose={close}
                onConfirm={() => {
                    router.delete(address, { ...done, data: { ids } });
                }}
            />
            {open?.name === 'category' ? <CategoryDialog courseId={course.id} categories={categories} category={open.category} parentId={open.parentId} onClose={close} /> : null}
            {open?.name === 'delete-category' ? <DeleteCategory categories={categories} category={open.category} onClose={close} /> : null}
        </CourseFrame>
    );
}

interface CategoriesProps {
    readonly address: string;
    readonly categories: readonly BankCategory[];
    readonly chosen: number | null;
    readonly canChange: boolean;
    readonly onOpen: (open: Open) => void;
}

function Categories({ address, categories, chosen, canChange, onOpen }: CategoriesProps): ReactNode {
    const t = useQuestionT();
    const { number } = useFormat();

    return (
        <Card title={t('questions.categories')}>
            <ul className="k-bank__tree">
                <li className="k-bank__category" style={cssVars({ '--k-depth': '1' })}>
                    <AppLink href={address} aria-current={chosen === null ? 'true' : undefined}>
                        {t('questions.all')}
                    </AppLink>
                </li>
                {categories.map((category) => (
                    <li key={category.id} className="k-bank__category" style={cssVars({ '--k-depth': String(category.depth) })}>
                        <span>
                            <AppLink href={listUrl(address, { category: category.id })} aria-current={category.id === chosen ? 'true' : undefined}>
                                <bdi>{category.name}</bdi>
                            </AppLink>{' '}
                            <span className="k-field__hint">{number(category.questions)}</span>
                        </span>
                        {canChange ? (
                            <Menu
                                label={category.name}
                                items={[
                                    {
                                        key: 'edit',
                                        icon: 'edit',
                                        label: t('questions.category_edit'),
                                        onSelect: () => {
                                            onOpen({ name: 'category', category, parentId: category.parentId });
                                        },
                                    },
                                    {
                                        key: 'inside',
                                        icon: 'plus',
                                        label: t('questions.category_add_inside'),
                                        onSelect: () => {
                                            onOpen({ name: 'category', category: null, parentId: category.id });
                                        },
                                    },
                                    {
                                        key: 'delete',
                                        icon: 'trash',
                                        danger: true,
                                        separated: true,
                                        label: t('questions.delete'),
                                        onSelect: () => {
                                            onOpen({ name: 'delete-category', category });
                                        },
                                    },
                                ]}
                            />
                        ) : null}
                    </li>
                ))}
            </ul>
            {canChange ? (
                <Button
                    size="sm"
                    icon="plus"
                    onClick={() => {
                        onOpen({ name: 'category', category: null, parentId: null });
                    }}
                >
                    {t('questions.category_new')}
                </Button>
            ) : null}
        </Card>
    );
}

interface MoveProps {
    readonly categories: readonly BankCategory[];
    readonly onClose: () => void;
    readonly onMove: (categoryId: number) => void;
}

function Move({ categories, onClose, onMove }: MoveProps): ReactNode {
    const t = useQuestionT();
    const [id, setId] = useState(categories[0]?.id ?? 0);

    return (
        <Dialog
            open
            title={t('questions.move')}
            onClose={onClose}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button
                        variant="primary"
                        onClick={() => {
                            onMove(id);
                        }}
                    >
                        {t('questions.move')}
                    </Button>
                </>
            }
        >
            <Select
                wide
                label={t('questions.category')}
                value={id}
                options={categoryOptions(categories)}
                onChange={(event) => {
                    setId(Number(event.target.value));
                }}
            />
        </Dialog>
    );
}
