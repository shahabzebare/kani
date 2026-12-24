import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { plainNumber } from '@/lib/number';
import {
    Alert,
    AppLink,
    Button,
    ButtonLink,
    Card,
    ChoiceGroup,
    CourseFrame,
    EditorField,
    Form,
    Grid,
    Radio,
    Row,
    Select,
    Stack,
    TextField,
    type CourseHeader,
    type QuestionKind,
} from '@/ui';

import { contentOf, emptyContent, type Content } from '../components/content';
import { ContentFields } from '../components/ContentFields';
import { categoryOptions, questionKinds, type BankCategory, type QuestionUse, type VersionStatus } from '../components/types';
import { useQuestionT } from '../components/words';

interface QuestionFormProps {
    readonly course: CourseHeader;
    readonly categories: readonly BankCategory[];
    readonly kind: QuestionKind;
    readonly categoryId: number | null;
    /** Null for a new question. */
    readonly question: {
        readonly name: string;
        readonly text: string;
        readonly generalFeedback: string;
        readonly defaultMark: number;
        readonly content: Content['value'];
        readonly status: VersionStatus;
        readonly source: string;
        readonly version: number;
        readonly tags: readonly string[];
    } | null;
    readonly uses: readonly QuestionUse[];
    readonly action: string;
}

export default function QuestionForm({ course, categories, kind, categoryId, question, uses, action }: QuestionFormProps): ReactNode {
    const t = useQuestionT();
    const form = useForm(() => ({
        kind,
        categoryId: String(categoryId ?? categories[0]?.id ?? ''),
        name: question?.name ?? '',
        text: question?.text ?? '',
        generalFeedback: question?.generalFeedback ?? '',
        defaultMark: String(question?.defaultMark ?? 1),
        tags: question?.tags.join(', ') ?? '',
        status: question?.status === 'draft' ? 'draft' : 'ready',
        content: question === null ? emptyContent(kind) : contentOf(kind, question.content),
    }));
    const { data } = form;
    const errors: Readonly<Partial<Record<string, string>>> = form.errors;
    const back = `/courses/${course.id}/questions?category=${data.categoryId}`;

    return (
        <CourseFrame course={course} title={question?.name ?? t('questions.form.new')}>
            {uses.length === 0 ? null : (
                <Alert title={t.plural('questions.form.used', uses.length)}>
                    {t('questions.form.used_text')}{' '}
                    {uses.map(({ title, url }, index) => (
                        <span key={url}>
                            {index === 0 ? null : ' · '}
                            <AppLink href={url}>
                                <bdi>{title}</bdi>
                            </AppLink>
                        </span>
                    ))}
                </Alert>
            )}
            {question?.source === 'ai_draft' && question.status === 'draft' ? <Alert icon="sparkle" title={t('questions.form.ai_draft')} /> : null}
            <Form
                onSubmit={() => {
                    form.transform(({ tags, content, ...rest }) => ({
                        ...rest,
                        content: content.value,
                        tags: tags
                            .split(/[,،]/)
                            .map((tag) => tag.trim())
                            .filter((tag) => tag !== ''),
                    }));
                    form[question === null ? 'post' : 'put'](action);
                }}
            >
                {Object.keys(errors).length === 0 ? null : <Alert tone="danger" title={t('questions.form.problems')} />}
                <Card title={t('questions.form.question')}>
                    <Stack gap={4}>
                        {question === null ? (
                            <Select
                                label={t('questions.form.kind')}
                                value={data.kind}
                                options={questionKinds.map((value) => ({ value, label: t(`question.kind.${value}`) }))}
                                onChange={(event) => {
                                    const next = questionKinds.find((value) => value === event.target.value) ?? 'single_choice';
                                    form.setData((old) => ({ ...old, kind: next, content: emptyContent(next) }));
                                }}
                            />
                        ) : (
                            <p className="k-field__hint">{t(`question.kind.${kind}`)}</p>
                        )}
                        <EditorField
                            full
                            label={t('questions.form.text')}
                            value={data.text}
                            error={errors['text']}
                            onChange={(text) => {
                                form.setData('text', text);
                            }}
                        />
                    </Stack>
                </Card>
                <ContentFields
                    key={data.kind}
                    content={data.content}
                    errors={errors}
                    onChange={(content) => {
                        form.setData('content', content);
                    }}
                />
                <Card title={t('questions.form.more')}>
                    <Stack gap={4}>
                        <Grid min={200}>
                            <TextField
                                dir="ltr"
                                inputMode="decimal"
                                label={t('questions.form.mark')}
                                value={data.defaultMark}
                                error={errors['defaultMark']}
                                onChange={(event) => {
                                    form.setData('defaultMark', plainNumber(event.target.value));
                                }}
                            />
                            <Select
                                label={t('questions.category')}
                                value={data.categoryId}
                                error={errors['categoryId']}
                                options={categoryOptions(categories)}
                                onChange={(event) => {
                                    form.setData('categoryId', event.target.value);
                                }}
                            />
                        </Grid>
                        <TextField
                            wide
                            label={t('questions.form.name')}
                            hint={t('questions.form.name_hint')}
                            maxLength={255}
                            value={data.name}
                            error={errors['name']}
                            onChange={(event) => {
                                form.setData('name', event.target.value);
                            }}
                        />
                        <TextField
                            wide
                            label={t('questions.form.tags')}
                            hint={t('questions.form.tags_hint')}
                            value={data.tags}
                            error={errors['tags'] ?? Object.entries(errors).find(([key]) => key.startsWith('tags.'))?.[1]}
                            onChange={(event) => {
                                form.setData('tags', event.target.value);
                            }}
                        />
                        <EditorField
                            label={t('questions.form.explanation')}
                            hint={t('questions.form.explanation_hint')}
                            value={data.generalFeedback}
                            error={errors['generalFeedback']}
                            onChange={(generalFeedback) => {
                                form.setData('generalFeedback', generalFeedback);
                            }}
                        />
                        <ChoiceGroup legend={t('questions.form.status')}>
                            {(['ready', 'draft'] as const).map((status) => (
                                <Radio
                                    key={status}
                                    name="status"
                                    label={t(`questions.status.${status}`)}
                                    hint={t(`questions.form.${status}_hint`)}
                                    checked={data.status === status}
                                    onChange={() => {
                                        form.setData('status', status);
                                    }}
                                />
                            ))}
                        </ChoiceGroup>
                    </Stack>
                </Card>
                <Row>
                    <Button type="submit" variant="primary" busyLabel={form.processing && t('ui.saving')}>
                        {t('ui.save')}
                    </Button>
                    <ButtonLink variant="ghost" href={back} prefetch={false}>
                        {t('ui.cancel')}
                    </ButtonLink>
                </Row>
            </Form>
        </CourseFrame>
    );
}
