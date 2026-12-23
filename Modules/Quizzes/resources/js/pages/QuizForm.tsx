import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { plainNumber } from '@/lib/number';
import {
    Alert,
    Button,
    ButtonLink,
    Card,
    Checkbox,
    ChoiceGroup,
    CourseFrame,
    EditorField,
    Form,
    Grid,
    Radio,
    RadioCard,
    Row,
    Select,
    Stack,
    TextArea,
    TextField,
    type CourseHeader,
} from '@/ui';

import { presets, startDraft, toForm, type QuizDraft, type QuizValues } from '../components/quizValues';
import type { QuizItem } from '../components/types';
import { useQuizT } from '../components/words';

interface QuizFormProps {
    readonly course: CourseHeader;
    readonly item: QuizItem | null;
    readonly quiz: QuizValues | null;
    readonly gradeCategories: readonly { readonly id: number; readonly name: string; readonly depth: number }[];
    readonly action: string;
}

type Errors = Readonly<Partial<Record<string, string>>>;

interface PartProps {
    readonly draft: QuizDraft;
    readonly errors: Errors;
    readonly onChange: (changes: Partial<QuizDraft>) => void;
}

const kinds = ['practice', 'midterm', 'final'] as const;
const methods = ['highest', 'average', 'first', 'last'] as const;
const reviews = ['exam', 'practice', 'marks_after_close', 'nothing'] as const;

export default function QuizForm({ course, item, quiz, gradeCategories, action }: QuizFormProps): ReactNode {
    const t = useQuizT();
    const form = useForm(() => ({ ...startDraft(item, quiz) }));
    const draft: QuizDraft = form.data;
    const errors: Errors = form.errors;
    const onChange = (changes: Partial<QuizDraft>): void => {
        form.setData((data) => ({ ...data, ...changes }));
    };
    const part = { draft, errors, onChange };

    return (
        <CourseFrame course={course} title={item?.title ?? t('quizzes.form.new')}>
            <Form
                onSubmit={() => {
                    form.transform((data) => toForm(data, item?.showDescription ?? false));
                    form[item === null ? 'post' : 'put'](action);
                }}
            >
                {Object.keys(errors).length === 0 ? null : <Alert tone="danger" title={t('quizzes.form.problems')} />}
                <Card title={t('quizzes.form.general')}>
                    <Stack gap={4}>
                        <ChoiceGroup legend={t('quizzes.form.kind')}>
                            <Grid min={200}>
                                {kinds.map((kind) => (
                                    <RadioCard
                                        key={kind}
                                        name="preset"
                                        label={t(`quizzes.form.${kind}`)}
                                        hint={t(`quizzes.form.${kind}_hint`)}
                                        checked={draft.preset === kind}
                                        onChange={() => {
                                            onChange({ preset: kind, ...presets[kind] });
                                        }}
                                    />
                                ))}
                            </Grid>
                        </ChoiceGroup>
                        <TextField
                            wide
                            label={t('quizzes.form.title')}
                            value={draft.title}
                            error={errors['details.title']}
                            maxLength={255}
                            onChange={(event) => {
                                onChange({ title: event.target.value });
                            }}
                        />
                        <EditorField
                            label={t('quizzes.form.description')}
                            value={draft.description}
                            error={errors['details.description']}
                            onChange={(description) => {
                                onChange({ description });
                            }}
                        />
                        <Checkbox
                            label={t('quizzes.form.visible')}
                            checked={draft.isVisible}
                            onChange={(event) => {
                                onChange({ isVisible: event.target.checked });
                            }}
                        />
                    </Stack>
                </Card>
                <Times {...part} />
                <Marks {...part} categories={gradeCategories} />
                <Questions {...part} />
                <Review {...part} />
                <Safety {...part} />
                <Row>
                    <Button type="submit" variant="primary" busyLabel={form.processing && t('ui.saving')}>
                        {t(item === null ? 'quizzes.form.next' : 'ui.save')}
                    </Button>
                    <ButtonLink variant="ghost" href={item === null ? `${course.url}?mode=edit` : `/quizzes/${item.id}`} prefetch={false}>
                        {t('ui.cancel')}
                    </ButtonLink>
                </Row>
            </Form>
        </CourseFrame>
    );
}

type NumberKey = 'timeLimit' | 'attempts' | 'maxPoints' | 'passPoints' | 'perPage';

function NumberField({ draft, errors, onChange, field, label, hint }: PartProps & { readonly field: NumberKey; readonly label: string; readonly hint?: string }): ReactNode {
    return (
        <TextField
            dir="ltr"
            inputMode="decimal"
            autoComplete="off"
            label={label}
            hint={hint}
            value={draft[field]}
            error={errors[field]}
            onChange={(event) => {
                onChange({ [field]: plainNumber(event.target.value) });
            }}
        />
    );
}

function Times(part: PartProps): ReactNode {
    const t = useQuizT();
    const { draft, errors, onChange } = part;

    return (
        <Card title={t('quizzes.form.times')}>
            <Grid min={220}>
                {(['opensAt', 'closesAt'] as const).map((key) => (
                    <TextField
                        key={key}
                        type="datetime-local"
                        dir="ltr"
                        label={t(key === 'opensAt' ? 'quizzes.facts.opens' : 'quizzes.facts.closes')}
                        value={draft[key]}
                        error={errors[key]}
                        hint={key === 'closesAt' && draft.review !== 'practice' && draft.review !== 'nothing' ? t('quizzes.form.closes_hint') : undefined}
                        onChange={(event) => {
                            onChange({ [key]: event.target.value });
                        }}
                    />
                ))}
                <NumberField {...part} field="timeLimit" label={t('quizzes.form.time_limit')} hint={t('quizzes.form.time_limit_hint')} />
            </Grid>
        </Card>
    );
}

function Marks({ categories, ...part }: PartProps & { readonly categories: QuizFormProps['gradeCategories'] }): ReactNode {
    const t = useQuizT();
    const { draft, errors, onChange } = part;

    return (
        <Card title={t('quizzes.form.marks')}>
            <Grid min={220}>
                <NumberField {...part} field="maxPoints" label={t('quizzes.form.max_points')} />
                <NumberField {...part} field="passPoints" label={t('quizzes.facts.pass')} hint={t('quizzes.form.optional')} />
                {categories.length === 0 ? null : (
                    <Select
                        label={t('quizzes.form.category')}
                        value={draft.categoryId}
                        error={errors['categoryId']}
                        options={[
                            { value: '', label: t('quizzes.form.no_category') },
                            ...categories.map(({ id, name, depth }) => ({ value: String(id), label: '\u00A0\u00A0\u00A0'.repeat(depth) + name })),
                        ]}
                        onChange={(event) => {
                            onChange({ categoryId: event.target.value });
                        }}
                    />
                )}
                <NumberField {...part} field="attempts" label={t('quizzes.facts.attempts')} hint={t('quizzes.form.attempts_hint')} />
                {draft.attempts === '1' ? null : (
                    <Select
                        label={t('quizzes.facts.counts')}
                        value={draft.gradeMethod}
                        options={methods.map((value) => ({ value, label: t(`quizzes.method.${value}`) }))}
                        onChange={(event) => {
                            onChange({ gradeMethod: methods.find((value) => value === event.target.value) ?? 'highest' });
                        }}
                    />
                )}
            </Grid>
        </Card>
    );
}

function Questions(part: PartProps): ReactNode {
    const t = useQuizT();
    const { draft, onChange } = part;

    return (
        <Card title={t('quizzes.questions')}>
            <Stack gap={4}>
                <NumberField {...part} field="perPage" label={t('quizzes.form.per_page')} hint={t('quizzes.form.per_page_hint')} />
                <Checkbox
                    label={t('quizzes.form.shuffle_questions')}
                    checked={draft.shuffleQuestions}
                    onChange={(event) => {
                        onChange({ shuffleQuestions: event.target.checked });
                    }}
                />
                <Checkbox
                    label={t('quizzes.form.shuffle_choices')}
                    hint={t('quizzes.form.shuffle_choices_hint')}
                    checked={draft.shuffleChoices}
                    onChange={(event) => {
                        onChange({ shuffleChoices: event.target.checked });
                    }}
                />
                <Checkbox
                    label={t('quizzes.form.sequential')}
                    hint={t('quizzes.form.sequential_hint')}
                    checked={draft.navigation === 'sequential'}
                    onChange={(event) => {
                        onChange({ navigation: event.target.checked ? 'sequential' : 'free' });
                    }}
                />
            </Stack>
        </Card>
    );
}

function Review({ draft, onChange }: PartProps): ReactNode {
    const t = useQuizT();

    return (
        <Card title={t('quizzes.form.review')}>
            <Stack gap={4}>
                <ChoiceGroup legend={t('quizzes.facts.review')}>
                    {reviews.map((review) => (
                        <Radio
                            key={review}
                            name="review"
                            label={t(`quizzes.review_preset.${review}`)}
                            hint={t(`quizzes.review_preset.${review}_hint`)}
                            checked={draft.review === review}
                            onChange={() => {
                                onChange({ review });
                            }}
                        />
                    ))}
                </ChoiceGroup>
                <Checkbox
                    label={t('quizzes.form.anonymous')}
                    hint={t('quizzes.form.anonymous_hint')}
                    checked={draft.anonymous}
                    onChange={(event) => {
                        onChange({ anonymous: event.target.checked });
                    }}
                />
            </Stack>
        </Card>
    );
}

function Safety({ draft, errors, onChange }: PartProps): ReactNode {
    const t = useQuizT();
    const network = errors['networks'] ?? Object.entries(errors).find(([key]) => key.startsWith('networks.'))?.[1];

    return (
        <Card title={t('quizzes.form.safety')}>
            <Stack gap={4}>
                <TextField
                    dir="auto"
                    autoComplete="off"
                    label={t('quizzes.start.password')}
                    hint={t('quizzes.form.password_hint')}
                    value={draft.password}
                    error={errors['password']}
                    maxLength={64}
                    onChange={(event) => {
                        onChange({ password: event.target.value });
                    }}
                />
                <TextArea
                    dir="ltr"
                    rows={3}
                    label={t('quizzes.form.networks')}
                    hint={t('quizzes.form.networks_hint')}
                    placeholder="10.20.0.0/16"
                    value={draft.networks}
                    error={network}
                    onChange={(event) => {
                        onChange({ networks: event.target.value });
                    }}
                />
            </Stack>
        </Card>
    );
}
