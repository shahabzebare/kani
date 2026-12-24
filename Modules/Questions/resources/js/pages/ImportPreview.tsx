import { router, usePage, usePoll } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import {
    Alert,
    Badge,
    Button,
    ButtonAnchor,
    ButtonLink,
    Card,
    Checkbox,
    Code,
    ConfirmDialog,
    CourseFrame,
    cssVars,
    EmptyState,
    FilterChips,
    Pagination,
    Row,
    Select,
    Stack,
    type CourseHeader,
} from '@/ui';

import { ImportItems, SourceType } from '../components/ImportItems';
import { itemStatuses, openStatuses, stepTones, withChoice, type FileCategory, type ImportItem, type ImportSummary, type ItemStatus } from '../components/importTypes';
import { categoryOptions, type BankCategory } from '../components/types';
import { useQuestionT } from '../components/words';
import { listUrl } from '../listUrl';

import '../components/questions.css';

export interface ImportPreviewProps {
    readonly course: CourseHeader;
    readonly import: ImportSummary;
    readonly items: readonly ImportItem[];
    readonly pages: { readonly page: number; readonly perPage: number; readonly total: number };
    /** The filter of the list. */
    readonly status: ItemStatus | null;
    readonly wanted: number;
    /** How many questions there are of each type that Kani doesn't have. */
    readonly unsupported: Readonly<Record<string, number>>;
    readonly fileCategories: readonly FileCategory[];
    readonly categories: readonly BankCategory[];
}

const inPlace = { preserveScroll: true, preserveState: true };

export default function ImportPreview(props: ImportPreviewProps): ReactNode {
    const { course, import: file } = props;
    const t = useQuestionT();
    const { date } = useFormat();
    const [isDropping, setIsDropping] = useState(false);
    const address = `/question-imports/${file.id}`;
    const canDrop = file.status === 'preview_ready' || file.status === 'awaiting_encoding';

    return (
        <CourseFrame
            course={course}
            title={t('questions.import.title')}
            meta={
                <Row gap={2}>
                    <Code>{file.fileName}</Code>
                    <Badge tone={stepTones[file.status]}>{t(`questions.import.step.${file.status}`)}</Badge>
                    <span>{date(file.createdAt)}</span>
                </Row>
            }
            actions={
                canDrop ? (
                    <Button
                        onClick={() => {
                            setIsDropping(true);
                        }}
                    >
                        {t('questions.import.drop')}
                    </Button>
                ) : null
            }
        >
            <Stack>
                <Step {...props} address={address} />
            </Stack>
            <ConfirmDialog
                open={isDropping}
                title={t('questions.import.drop_title')}
                description={t('questions.import.drop_text')}
                confirmLabel={t('questions.import.drop')}
                destructive
                onClose={() => {
                    setIsDropping(false);
                }}
                onConfirm={() => {
                    router.delete(address);
                }}
            />
        </CourseFrame>
    );
}

type StepProps = ImportPreviewProps & { readonly address: string };

function Step(props: StepProps): ReactNode {
    const { course, import: file, address } = props;
    const t = useQuestionT();

    switch (file.status) {
        case 'parsing':
            return <Waiting title={t('questions.import.reading', { file: file.fileName })} />;
        case 'committing':
            return <Waiting title={t('questions.import.writing')} />;
        case 'awaiting_encoding':
            return <Encodings file={file} address={address} />;
        case 'failed':
            return (
                <>
                    <Alert tone="danger" title={t('questions.import.failed', { file: file.fileName })}>
                        <Failure file={file} />
                    </Alert>
                    <div>
                        <ButtonLink variant="primary" href={`/courses/${course.id}/questions/import`}>
                            {t('questions.import.another')}
                        </ButtonLink>
                    </div>
                </>
            );
        case 'preview_ready':
            return <Choose {...props} />;
        case 'completed':
            return <Done {...props} />;
        case 'undone':
            return (
                <>
                    <Alert title={t.plural('questions.import.undone', file.counts.undone ?? 0)}>{(file.counts.kept ?? 0) === 0 ? null : t.plural('questions.import.kept', file.counts.kept ?? 0)}</Alert>
                    <ToBank courseId={course.id} />
                </>
            );
    }
}

/** Asks the server every two seconds whether the work is done. */
function Waiting({ title }: { readonly title: string }): ReactNode {
    const t = useQuestionT();
    usePoll(2000);

    return (
        <Alert icon="clock" title={title}>
            {t('questions.import.reading_text')}
        </Alert>
    );
}

function Failure({ file }: { readonly file: ImportSummary }): ReactNode {
    const t = useQuestionT();

    return file.failure === null ? null : t(`questions.import.failure.${file.failure}`, { detail: file.failureDetail ?? '' });
}

function ToBank({ courseId }: { readonly courseId: number }): ReactNode {
    const t = useQuestionT();

    return (
        <div>
            <ButtonLink href={`/courses/${courseId}/questions`}>{t('questions.import.to_bank')}</ButtonLink>
        </div>
    );
}

function Encodings({ file, address }: { readonly file: ImportSummary; readonly address: string }): ReactNode {
    const t = useQuestionT();

    return (
        <>
            <Alert tone="warning" icon="info" title={t('questions.import.encoding_title')}>
                {t('questions.import.encoding_text')}
            </Alert>
            {file.samples.map(({ encoding, lines }) => (
                <Card
                    key={encoding}
                    title={t(`questions.import.encoding.${encoding}`)}
                    action={
                        <Button
                            size="sm"
                            aria-label={`${t('questions.import.encoding_use')}: ${t(`questions.import.encoding.${encoding}`)}`}
                            onClick={() => {
                                router.put(`${address}/encoding`, { encoding });
                            }}
                        >
                            {t('questions.import.encoding_use')}
                        </Button>
                    }
                >
                    {lines.map((line) => (
                        <p key={line} dir="auto" className="k-import__sample">
                            {line}
                        </p>
                    ))}
                </Card>
            ))}
        </>
    );
}

/** The questions before they go into the bank. */
function Choose(props: StepProps): ReactNode {
    const { import: file, items, address, status, wanted, fileCategories, categories } = props;
    const t = useQuestionT();
    const { import: problem } = usePage().props.errors;
    const [asDrafts, setAsDrafts] = useState(false);
    const [isSending, setIsSending] = useState(false);

    const chooseAll = (isWanted: boolean): void => {
        router.put(`${address}/items`, { status, isWanted }, inPlace);
    };

    return (
        <>
            {file.failure === null ? null : (
                <Alert tone="danger" title={t('questions.import.failed', { file: file.fileName })}>
                    <Failure file={file} />
                </Alert>
            )}
            <LeftOut {...props} />
            {fileCategories.length === 0 ? null : (
                <Card title={t('questions.import.categories')}>
                    <p>{t('questions.import.categories_hint')}</p>
                    {fileCategories.map(({ id, name, depth, categoryId }) => (
                        <div key={id} className="k-import__category" style={cssVars({ '--k-depth': String(depth) })}>
                            <Select
                                wide
                                label={name}
                                value={categoryId ?? ''}
                                options={[{ value: '', label: t('questions.import.category_new') }, ...categoryOptions(categories)]}
                                onChange={(event) => {
                                    router.put(`${address}/categories/${id}`, { categoryId: event.target.value === '' ? null : Number(event.target.value) }, inPlace);
                                }}
                            />
                        </div>
                    ))}
                </Card>
            )}
            <div className="k-import__bar">
                <Checkbox
                    label={t('questions.import.as_drafts')}
                    hint={t('questions.import.as_drafts_hint')}
                    checked={asDrafts}
                    onChange={(event) => {
                        setAsDrafts(event.target.checked);
                    }}
                />
                {problem === undefined ? null : <Alert tone="danger" title={problem} />}
                {wanted === 0 ? (
                    <p className="k-field__hint">{t('questions.import.nothing_chosen')}</p>
                ) : (
                    <Button
                        variant="primary"
                        busyLabel={isSending && t('questions.import.writing')}
                        onClick={() => {
                            router.post(
                                `${address}/confirm`,
                                { asDrafts },
                                {
                                    onStart: () => {
                                        setIsSending(true);
                                    },
                                    onFinish: () => {
                                        setIsSending(false);
                                    },
                                },
                            );
                        }}
                    >
                        {t.plural('questions.import.confirm', wanted)}
                    </Button>
                )}
            </div>
            <List
                {...props}
                onChoose={(item, isWanted) => {
                    router.optimistic<ImportPreviewProps>((page) => withChoice(page, item.id, isWanted)).put(`${address}/items`, { ids: [item.id], isWanted }, inPlace);
                }}
                actions={
                    status !== null && openStatuses.includes(status) && items.length > 0 ? (
                        <Row>
                            <Button
                                size="sm"
                                onClick={() => {
                                    chooseAll(true);
                                }}
                            >
                                {t('questions.import.take_all')}
                            </Button>
                            <Button
                                size="sm"
                                onClick={() => {
                                    chooseAll(false);
                                }}
                            >
                                {t('questions.import.leave_all')}
                            </Button>
                        </Row>
                    ) : null
                }
            />
        </>
    );
}

function Done(props: StepProps): ReactNode {
    const { course, import: file, address } = props;
    const t = useQuestionT();
    const { date } = useFormat();
    const [isUndoing, setIsUndoing] = useState(false);
    const undoText = t('questions.import.done_text', { date: date(file.expiresAt) });

    return (
        <>
            <Alert tone="success" title={t.plural('questions.import.done', file.counts.imported ?? 0)}>
                {undoText}
            </Alert>
            <Row>
                <ButtonLink variant="primary" href={`/courses/${course.id}/questions`}>
                    {t('questions.import.to_bank')}
                </ButtonLink>
                <Button
                    onClick={() => {
                        setIsUndoing(true);
                    }}
                >
                    {t('questions.import.undo')}
                </Button>
            </Row>
            <LeftOut {...props} />
            <List {...props} />
            <ConfirmDialog
                open={isUndoing}
                title={t('questions.import.undo_title')}
                description={undoText}
                confirmLabel={t('questions.import.undo')}
                destructive
                onClose={() => {
                    setIsUndoing(false);
                }}
                onConfirm={() => {
                    router.post(`${address}/undo`);
                    setIsUndoing(false);
                }}
            />
        </>
    );
}

/** Says first what can't come in, so that nobody finds out during an exam. */
function LeftOut({ import: file, unsupported, address }: StepProps): ReactNode {
    const t = useQuestionT();
    const { number } = useFormat();
    const { error = 0, unsupported: others = 0 } = file.counts;

    if (error + others === 0) {
        return null;
    }

    return (
        <Alert tone="warning" icon="warning" title={t.plural('questions.import.cant', error + others)}>
            <ul className="k-import__notes">
                {Object.entries(unsupported).map(([type, count]) => (
                    <li key={type}>
                        <SourceType type={type} />: {number(count)}
                    </li>
                ))}
                {error === 0 ? null : (
                    <li>
                        {t('questions.import.status.error')}: {number(error)}
                    </li>
                )}
            </ul>
            <p>{t('questions.import.cant_text')}</p>
            <ButtonAnchor size="sm" icon="download" href={`${address}/report`}>
                {t('questions.import.report')}
            </ButtonAnchor>
        </Alert>
    );
}

type ListProps = StepProps & {
    /** Only while the teacher can still choose. */
    readonly onChoose?: (item: ImportItem, isWanted: boolean) => void;
    readonly actions?: ReactNode;
};

function List({ import: file, items, pages, status, address, onChoose, actions }: ListProps): ReactNode {
    const t = useQuestionT();
    const { number } = useFormat();
    const present = itemStatuses.filter((value) => (file.counts[value] ?? 0) > 0);

    return (
        <>
            <FilterChips<ItemStatus | 'all'>
                label={t('questions.import.column.status')}
                value={status ?? 'all'}
                options={[
                    { value: 'all', label: t('questions.import.status.all') },
                    ...present.map((value) => ({ value, label: `${t(`questions.import.status.${value}`)} (${number(file.counts[value] ?? 0)})` })),
                ]}
                onChange={(value) => {
                    router.visit(listUrl(address, { status: value === 'all' ? null : value }), inPlace);
                }}
            />
            {actions}
            {items.length === 0 ? (
                <EmptyState title={t('questions.import.none')}>{t('questions.empty_filter')}</EmptyState>
            ) : (
                <ImportItems items={items} onChoose={onChoose} />
            )}
            {pages.total > pages.perPage ? <Pagination {...pages} hrefFor={(page) => listUrl(address, { status, page })} /> : null}
        </>
    );
}
