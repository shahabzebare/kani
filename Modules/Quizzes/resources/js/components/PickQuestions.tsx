import { useEffect, useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Badge, Button, Checkbox, Dialog, Form, Loading, Row, Select, Skeleton, Stack, TextField, type QuestionKind } from '@/ui';

import { listUrl } from '../listUrl';
import type { BankCategory } from './types';
import { useQuizT } from './words';

import './exam.css';

/** What the quiz needs of QuestionRowData. */
export interface PickedQuestion {
    readonly id: number;
    readonly name: string;
    readonly kind: QuestionKind;
    readonly mark: number;
    readonly isUsable: boolean;
}

interface Found {
    readonly rows: readonly PickedQuestion[];
    readonly total: number;
}

const perPage = 50;

export function categoryOptions(categories: readonly BankCategory[]): readonly { readonly value: string; readonly label: string }[] {
    return categories.map(({ id, name, depth }) => ({ value: String(id), label: '\u00A0\u00A0\u00A0'.repeat(depth - 1) + name }));
}

function isFound(value: unknown): value is Found {
    return typeof value === 'object' && value !== null && 'rows' in value && 'total' in value;
}

async function load(url: string, signal: AbortSignal): Promise<Found | null> {
    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' }, signal });
        const found: unknown = await response.json();

        return response.ok && isFound(found) ? found : null;
    } catch {
        return null;
    }
}

interface PickQuestionsProps {
    readonly courseId: number;
    readonly categories: readonly BankCategory[];
    /** Questions that are in the quiz already. */
    readonly taken: ReadonlySet<number>;
    readonly onClose: () => void;
    readonly onPick: (questions: readonly PickedQuestion[]) => void;
}

/** Chooses questions from the course's bank without leaving the quiz. */
export function PickQuestions({ courseId, categories, taken, onClose, onPick }: PickQuestionsProps): ReactNode {
    const t = useQuizT();
    const { number } = useFormat();
    const [category, setCategory] = useState('');
    const [text, setText] = useState('');
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);
    const [chosen, setChosen] = useState<readonly PickedQuestion[]>([]);
    const [result, setResult] = useState<{ readonly url: string; readonly found: Found | null } | null>(null);
    const url = listUrl(`/courses/${courseId}/questions/pick`, { category, search, page });

    useEffect(() => {
        const controller = new AbortController();

        void load(url, controller.signal).then((found) => {
            if (!controller.signal.aborted) {
                setResult({ url, found });
            }
        });

        return () => {
            controller.abort();
        };
    }, [url]);

    const found = result?.url === url ? result.found : undefined;

    return (
        <Dialog
            open
            title={t('quizzes.layout.add')}
            onClose={onClose}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button
                        variant="primary"
                        disabled={chosen.length === 0}
                        onClick={() => {
                            onPick(chosen);
                        }}
                    >
                        {t.plural('quizzes.layout.add_count', chosen.length)}
                    </Button>
                </>
            }
        >
            <Stack gap={3}>
                <Form
                    onSubmit={() => {
                        setSearch(text.trim());
                        setPage(1);
                    }}
                >
                    <Row>
                        <TextField
                            type="search"
                            label={t('ui.search')}
                            value={text}
                            onChange={(event) => {
                                setText(event.target.value);
                            }}
                        />
                        <Select
                            label={t('quizzes.layout.category')}
                            value={category}
                            options={[{ value: '', label: t('quizzes.layout.every_category') }, ...categoryOptions(categories)]}
                            onChange={(event) => {
                                setCategory(event.target.value);
                                setPage(1);
                            }}
                        />
                    </Row>
                </Form>
                {found === undefined ? (
                    <Loading label={t('quizzes.attempt.loading')}>
                        <Skeleton />
                    </Loading>
                ) : null}
                {found === null ? <Alert tone="danger" title={t('ui.network_error')} /> : null}
                {found === undefined || found === null ? null : (
                    <>
                        {found.rows.length === 0 ? <p>{t('ui.no_results')}</p> : null}
                        <ul className="k-pick">
                            {found.rows.map((question) => (
                                <li key={question.id}>
                                    <Checkbox
                                        label={question.name}
                                        hint={
                                            <Row gap={2}>
                                                <span>{t(`question.kind.${question.kind}`)}</span>
                                                <span>{t.plural('ui.points', question.mark)}</span>
                                                {question.isUsable ? null : <Badge>{t('status.draft')}</Badge>}
                                                {taken.has(question.id) ? <span>{t('quizzes.layout.taken')}</span> : null}
                                            </Row>
                                        }
                                        disabled={taken.has(question.id)}
                                        checked={taken.has(question.id) || chosen.some(({ id }) => id === question.id)}
                                        onChange={(event) => {
                                            setChosen(event.target.checked ? [...chosen, question] : chosen.filter(({ id }) => id !== question.id));
                                        }}
                                    />
                                </li>
                            ))}
                        </ul>
                        {found.total <= perPage ? null : (
                            <Row between>
                                <Button
                                    size="sm"
                                    disabled={page === 1}
                                    onClick={() => {
                                        setPage(page - 1);
                                    }}
                                >
                                    {t('ui.previous_page')}
                                </Button>
                                <span>{t('ui.showing', { from: number((page - 1) * perPage + 1), to: number(Math.min(page * perPage, found.total)), total: number(found.total) })}</span>
                                <Button
                                    size="sm"
                                    disabled={page * perPage >= found.total}
                                    onClick={() => {
                                        setPage(page + 1);
                                    }}
                                >
                                    {t('ui.next_page')}
                                </Button>
                            </Row>
                        )}
                    </>
                )}
            </Stack>
        </Dialog>
    );
}
