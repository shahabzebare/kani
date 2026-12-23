import { useId, useState, type ReactNode } from 'react';

import { plainNumber } from '@/lib/number';
import { Alert, Button, Card, Checkbox, ChoiceGroup, EditorField, Grid, IconButton, Radio, Row, Select, Stack, TextArea, TextField } from '@/ui';

import {
    emptyChoice,
    hasOwnShares,
    isPlain,
    rightOf,
    toHtml,
    toPercent,
    toPlain,
    withRight,
    type Choice,
    type ChoiceContent,
    type Content,
    type EssayContent,
    type NumericalContent,
    type ShortAnswerContent,
    type TrueFalseContent,
} from './content';
import { useQuestionT } from './words';

import './questions.css';

type Errors = Readonly<Partial<Record<string, string>>>;

interface PartProps<Value> {
    readonly value: Value;
    readonly errors: Errors;
    readonly onChange: (value: Value) => void;
}

interface ContentFieldsProps {
    readonly content: Content;
    readonly errors: Errors;
    readonly onChange: (content: Content) => void;
}

/** The part of the question form that differs between the types. */
export function ContentFields({ content, errors, onChange }: ContentFieldsProps): ReactNode {
    switch (content.kind) {
        case 'single_choice':
        case 'multi_choice':
            return (
                <Choices
                    kind={content.kind}
                    value={content.value}
                    errors={errors}
                    onChange={(value) => {
                        onChange({ kind: content.kind, value });
                    }}
                />
            );
        case 'true_false':
            return (
                <TrueFalse
                    value={content.value}
                    errors={errors}
                    onChange={(value) => {
                        onChange({ kind: 'true_false', value });
                    }}
                />
            );
        case 'short_answer':
            return (
                <ShortAnswer
                    value={content.value}
                    errors={errors}
                    onChange={(value) => {
                        onChange({ kind: 'short_answer', value });
                    }}
                />
            );
        case 'numerical':
            return (
                <Numerical
                    value={content.value}
                    errors={errors}
                    onChange={(value) => {
                        onChange({ kind: 'numerical', value });
                    }}
                />
            );
        case 'essay':
            return (
                <Essay
                    value={content.value}
                    errors={errors}
                    onChange={(value) => {
                        onChange({ kind: 'essay', value });
                    }}
                />
            );
    }
}

interface FeedbackProps {
    readonly value: string | null;
    readonly label: string;
    readonly onChange: (value: string | null) => void;
}

/** One line that students see with their result. Text that was formatted elsewhere keeps its editor. */
function Feedback({ value, label, onChange }: FeedbackProps): ReactNode {
    const [isRich] = useState(!isPlain(value ?? ''));

    return isRich ? (
        <EditorField label={label} value={value ?? ''} onChange={onChange} />
    ) : (
        <TextField
            wide
            label={label}
            value={toPlain(value ?? '')}
            onChange={(event) => {
                onChange(event.target.value === '' ? null : toHtml(event.target.value));
            }}
        />
    );
}

interface ShareProps {
    readonly fraction: number;
    readonly error: string | undefined;
    readonly onChange: (fraction: number) => void;
}

function Share({ fraction, error, onChange }: ShareProps): ReactNode {
    const t = useQuestionT();
    // What is typed can be half a number, such as "-" or "33.".
    const [text, setText] = useState(toPercent(fraction));

    return (
        <TextField
            dir="ltr"
            inputMode="text"
            autoComplete="off"
            label={t('questions.form.share')}
            value={text}
            error={error}
            onChange={(event) => {
                const typed = event.target.value.replace('−', '-');
                const sign = typed.trim().startsWith('-') ? '-' : '';
                const next = sign + plainNumber(typed.replaceAll('-', ''));
                setText(next);
                onChange((Number(next) || 0) / 100);
            }}
        />
    );
}

function Choices({ kind, value, errors, onChange }: PartProps<ChoiceContent> & { readonly kind: 'single_choice' | 'multi_choice' }): ReactNode {
    const t = useQuestionT();
    const name = useId();
    const { choices } = value;
    const right = rightOf(choices);
    const [byHand, setByHand] = useState(hasOwnShares(kind, choices));
    const [withFeedback, setWithFeedback] = useState(choices.some(({ feedback }) => feedback !== null));
    // Rows can be removed from the middle, and a new choice has no id yet.
    const [keys, setKeys] = useState(() => choices.map((_, index) => index));
    const isShared = value.scoring === 'partial';

    const setChoices = (next: readonly Choice[], isTicked = false): void => {
        onChange({ ...value, choices: byHand && !isTicked ? next : withRight(kind, next, rightOf(next)) });
    };
    const change = (index: number, changes: Partial<Choice>): void => {
        onChange({ ...value, choices: choices.map((choice, other) => (other === index ? { ...choice, ...changes } : choice)) });
    };

    return (
        <Card title={t('questions.form.choices')}>
            <Stack gap={4}>
                {errors['content.choices'] === undefined ? null : <Alert tone="danger" title={errors['content.choices']} />}
                <ol className="k-choices">
                    {choices.map((choice, index) => (
                        <li key={keys[index]} className="k-choice-row">
                            <label className="k-choice-row__right">
                                <input
                                    type={kind === 'single_choice' ? 'radio' : 'checkbox'}
                                    name={name}
                                    checked={kind === 'single_choice' ? choice.fraction === 1 : choice.fraction > 0}
                                    onChange={(event) => {
                                        const next = new Set(kind === 'single_choice' ? [] : right);
                                        next[event.target.checked ? 'add' : 'delete'](index);
                                        onChange({ ...value, choices: withRight(kind, choices, next) });
                                    }}
                                />
                                <span>{t('questions.form.right')}</span>
                            </label>
                            <div className="k-choice-row__fields">
                                <ChoiceText
                                    label={t('questions.form.choice', { number: index + 1 })}
                                    value={choice.text}
                                    error={errors[`content.choices.${index}.text`]}
                                    onChange={(text) => {
                                        change(index, { text });
                                    }}
                                />
                                {byHand && isShared ? (
                                    <Share
                                        // Ticking another choice changes every share.
                                        key={right.size}
                                        fraction={choice.fraction}
                                        error={errors[`content.choices.${index}.fraction`]}
                                        onChange={(fraction) => {
                                            change(index, { fraction });
                                        }}
                                    />
                                ) : null}
                                {withFeedback ? (
                                    <Feedback
                                        label={t('questions.form.feedback')}
                                        value={choice.feedback}
                                        onChange={(feedback) => {
                                            change(index, { feedback });
                                        }}
                                    />
                                ) : null}
                            </div>
                            <IconButton
                                icon="trash"
                                label={t('questions.form.remove_choice', { number: index + 1 })}
                                disabled={choices.length <= 2}
                                onClick={() => {
                                    setKeys(keys.toSpliced(index, 1));
                                    setChoices(choices.toSpliced(index, 1));
                                }}
                            />
                        </li>
                    ))}
                </ol>
                <Row>
                    <Button
                        icon="plus"
                        disabled={choices.length >= 20}
                        onClick={() => {
                            setKeys([...keys, Math.max(...keys) + 1]);
                            setChoices([...choices, emptyChoice]);
                        }}
                    >
                        {t('questions.form.add_choice')}
                    </Button>
                </Row>
                <Checkbox
                    label={t('questions.form.shuffle')}
                    checked={value.shuffle}
                    onChange={(event) => {
                        onChange({ ...value, shuffle: event.target.checked });
                    }}
                />
                {kind === 'single_choice' ? null : (
                    <ChoiceGroup legend={t('questions.form.scoring')}>
                        {(['partial', 'all_or_nothing'] as const).map((scoring) => (
                            <Radio
                                key={scoring}
                                name={`${name}-scoring`}
                                label={t(`questions.form.${scoring}`)}
                                hint={t(`questions.form.${scoring}_hint`)}
                                checked={value.scoring === scoring}
                                onChange={() => {
                                    onChange({ ...value, scoring });
                                }}
                            />
                        ))}
                    </ChoiceGroup>
                )}
                {isShared ? (
                    <Checkbox
                        label={t('questions.form.by_hand')}
                        hint={t('questions.form.by_hand_hint')}
                        checked={byHand}
                        onChange={(event) => {
                            setByHand(event.target.checked);

                            if (!event.target.checked) {
                                setChoices(choices, true);
                            }
                        }}
                    />
                ) : null}
                <Checkbox
                    label={t('questions.form.with_feedback')}
                    checked={withFeedback}
                    onChange={(event) => {
                        setWithFeedback(event.target.checked);

                        if (!event.target.checked) {
                            onChange({ ...value, choices: choices.map((choice) => ({ ...choice, feedback: null })) });
                        }
                    }}
                />
            </Stack>
        </Card>
    );
}

interface ChoiceTextProps {
    readonly label: string;
    readonly value: string;
    readonly error: string | undefined;
    readonly onChange: (html: string) => void;
}

/** A plain box, because most choices are a few words. The editor is one press away for formulas in bold or images. */
function ChoiceText({ label, value, error, onChange }: ChoiceTextProps): ReactNode {
    const t = useQuestionT();
    const [isRich, setIsRich] = useState(!isPlain(value));

    if (isRich) {
        return <EditorField full label={label} value={value} error={error} onChange={onChange} />;
    }

    return (
        <div className="k-choice-row__text">
            <TextField
                wide
                dir="auto"
                label={label}
                value={toPlain(value)}
                error={error}
                onChange={(event) => {
                    onChange(toHtml(event.target.value));
                }}
            />
            <IconButton
                icon="image"
                label={t('questions.form.format')}
                onClick={() => {
                    setIsRich(true);
                }}
            />
        </div>
    );
}

function TrueFalse({ value, onChange }: PartProps<TrueFalseContent>): ReactNode {
    const t = useQuestionT();
    const name = useId();

    return (
        <Card title={t('questions.form.right_answer')}>
            <Stack gap={4}>
                <ChoiceGroup legend={t('questions.form.right_answer')}>
                    {([true, false] as const).map((correct) => (
                        <Radio
                            key={String(correct)}
                            name={name}
                            label={t(correct ? 'question.true' : 'question.false')}
                            checked={value.correct === correct}
                            onChange={() => {
                                onChange({ ...value, correct });
                            }}
                        />
                    ))}
                </ChoiceGroup>
                <Feedback
                    label={t('questions.form.feedback_true')}
                    value={value.feedbackTrue}
                    onChange={(feedbackTrue) => {
                        onChange({ ...value, feedbackTrue });
                    }}
                />
                <Feedback
                    label={t('questions.form.feedback_false')}
                    value={value.feedbackFalse}
                    onChange={(feedbackFalse) => {
                        onChange({ ...value, feedbackFalse });
                    }}
                />
            </Stack>
        </Card>
    );
}

interface AnswerListProps<Item> {
    readonly items: readonly Item[];
    readonly empty: Item;
    readonly hint: string;
    readonly errors: Errors;
    readonly onChange: (items: readonly Item[]) => void;
    readonly children: (item: Item, index: number, change: (changes: Partial<Item>) => void) => ReactNode;
}

/** The accepted answers of a question that students type an answer to. */
function AnswerList<Item extends object>({ items, empty, hint, errors, onChange, children }: AnswerListProps<Item>): ReactNode {
    const t = useQuestionT();
    const [keys, setKeys] = useState(() => items.map((_, index) => index));

    return (
        <Stack gap={4}>
            <p className="k-field__hint">{hint}</p>
            {errors['content.answers'] === undefined ? null : <Alert tone="danger" title={errors['content.answers']} />}
            <ol className="k-choices">
                {items.map((item, index) => (
                    <li key={keys[index]} className="k-choice-row">
                        <div className="k-choice-row__fields">
                            {children(item, index, (changes) => {
                                onChange(items.map((other, at) => (at === index ? { ...other, ...changes } : other)));
                            })}
                        </div>
                        <IconButton
                            icon="trash"
                            label={t('questions.form.remove_answer', { number: index + 1 })}
                            disabled={items.length === 1}
                            onClick={() => {
                                setKeys(keys.toSpliced(index, 1));
                                onChange(items.toSpliced(index, 1));
                            }}
                        />
                    </li>
                ))}
            </ol>
            <Row>
                <Button
                    icon="plus"
                    disabled={items.length >= 20}
                    onClick={() => {
                        setKeys([...keys, Math.max(...keys) + 1]);
                        onChange([...items, empty]);
                    }}
                >
                    {t('questions.form.add_answer')}
                </Button>
            </Row>
        </Stack>
    );
}

function ShortAnswer({ value, errors, onChange }: PartProps<ShortAnswerContent>): ReactNode {
    const t = useQuestionT();

    return (
        <Card title={t('questions.form.accepted')}>
            <Stack gap={4}>
                <AnswerList
                    items={value.answers}
                    empty={{ text: '', fraction: 1, feedback: null }}
                    hint={t('questions.form.star_hint')}
                    errors={errors}
                    onChange={(answers) => {
                        onChange({ ...value, answers });
                    }}
                >
                    {(answer, index, change) => (
                        <>
                            <TextField
                                wide
                                dir="auto"
                                autoComplete="off"
                                label={t('questions.form.answer', { number: index + 1 })}
                                value={answer.text}
                                error={errors[`content.answers.${index}.text`]}
                                maxLength={500}
                                onChange={(event) => {
                                    change({ text: event.target.value });
                                }}
                            />
                            <Share
                                fraction={answer.fraction}
                                error={errors[`content.answers.${index}.fraction`]}
                                onChange={(fraction) => {
                                    change({ fraction });
                                }}
                            />
                            <Feedback
                                label={t('questions.form.feedback')}
                                value={answer.feedback}
                                onChange={(feedback) => {
                                    change({ feedback });
                                }}
                            />
                        </>
                    )}
                </AnswerList>
                <Select
                    wide
                    label={t('questions.form.matching')}
                    hint={t(`questions.form.matching_${value.matching}_hint`)}
                    value={value.matching}
                    options={(['standard', 'lenient', 'none'] as const).map((matching) => ({ value: matching, label: t(`questions.form.matching_${matching}`) }))}
                    onChange={(event) => {
                        const matching = event.target.value;
                        onChange({ ...value, matching: matching === 'lenient' || matching === 'none' ? matching : 'standard' });
                    }}
                />
                <Checkbox
                    label={t('questions.form.case')}
                    checked={value.caseSensitive}
                    onChange={(event) => {
                        onChange({ ...value, caseSensitive: event.target.checked });
                    }}
                />
            </Stack>
        </Card>
    );
}

function Numerical({ value, errors, onChange }: PartProps<NumericalContent>): ReactNode {
    const t = useQuestionT();
    const { units } = value;

    const setUnit = (index: number, changes: Partial<NumericalContent['units'][number]>): void => {
        onChange({ ...value, units: units.map((unit, other) => (other === index ? { ...unit, ...changes } : unit)) });
    };

    return (
        <>
            <Card title={t('questions.form.accepted')}>
                <AnswerList
                    items={value.answers}
                    empty={{ value: '', tolerance: '0', fraction: 1, feedback: null }}
                    hint={t('questions.form.number_hint')}
                    errors={errors}
                    onChange={(answers) => {
                        onChange({ ...value, answers });
                    }}
                >
                    {(answer, index, change) => (
                        <>
                            <Grid min={140}>
                                <TextField
                                    dir="ltr"
                                    autoComplete="off"
                                    label={t('questions.form.answer', { number: index + 1 })}
                                    value={answer.value}
                                    error={errors[`content.answers.${index}.value`]}
                                    onChange={(event) => {
                                        change({ value: event.target.value.trim() });
                                    }}
                                />
                                <TextField
                                    dir="ltr"
                                    inputMode="decimal"
                                    autoComplete="off"
                                    label={t('questions.form.tolerance')}
                                    value={answer.tolerance}
                                    error={errors[`content.answers.${index}.tolerance`]}
                                    onChange={(event) => {
                                        change({ tolerance: plainNumber(event.target.value) });
                                    }}
                                />
                                <Share
                                    fraction={answer.fraction}
                                    error={errors[`content.answers.${index}.fraction`]}
                                    onChange={(fraction) => {
                                        change({ fraction });
                                    }}
                                />
                            </Grid>
                            <Feedback
                                label={t('questions.form.feedback')}
                                value={answer.feedback}
                                onChange={(feedback) => {
                                    change({ feedback });
                                }}
                            />
                        </>
                    )}
                </AnswerList>
            </Card>
            <Card title={t('questions.form.units')}>
                <Stack gap={4}>
                    <p className="k-field__hint">{t('questions.form.units_hint')}</p>
                    {units.map((unit, index) => (
                        // The rows have no state of their own, so their place can name them.
                        // oxlint-disable-next-line react/no-array-index-key
                        <Row key={index}>
                            <TextField
                                dir="auto"
                                autoComplete="off"
                                label={t('questions.form.unit')}
                                value={unit.unit}
                                error={errors[`content.units.${index}.unit`]}
                                maxLength={30}
                                onChange={(event) => {
                                    setUnit(index, { unit: event.target.value.trim() });
                                }}
                            />
                            <TextField
                                dir="ltr"
                                inputMode="decimal"
                                autoComplete="off"
                                label={index === 0 ? t('questions.form.multiplier_first') : t('questions.form.multiplier', { unit: units[0]?.unit ?? '' })}
                                value={unit.multiplier}
                                disabled={index === 0}
                                error={errors[`content.units.${index}.multiplier`]}
                                onChange={(event) => {
                                    setUnit(index, { multiplier: plainNumber(event.target.value) });
                                }}
                            />
                            <IconButton
                                icon="trash"
                                label={t('questions.form.remove_unit', { unit: unit.unit })}
                                onClick={() => {
                                    const kept = units.toSpliced(index, 1);
                                    // Everything is measured against the first one.
                                    onChange({ ...value, units: kept.map((other, at) => (at === 0 ? { ...other, multiplier: '1' } : other)) });
                                }}
                            />
                        </Row>
                    ))}
                    <Row>
                        <Button
                            icon="plus"
                            disabled={units.length >= 10}
                            onClick={() => {
                                onChange({ ...value, units: [...units, { unit: '', multiplier: '1' }] });
                            }}
                        >
                            {t('questions.form.add_unit')}
                        </Button>
                    </Row>
                </Stack>
            </Card>
        </>
    );
}

function Essay({ value, errors, onChange }: PartProps<EssayContent>): ReactNode {
    const t = useQuestionT();
    const words = [
        ['minWords', 'questions.form.min_words'],
        ['maxWords', 'questions.form.max_words'],
    ] as const;

    return (
        <Card title={t('questions.form.essay')}>
            <Stack gap={4}>
                <p className="k-field__hint">{t('questions.form.essay_hint')}</p>
                <Grid min={180}>
                    {words.map(([key, label]) => (
                        <TextField
                            key={key}
                            dir="ltr"
                            inputMode="numeric"
                            label={t(label)}
                            value={value[key] ?? ''}
                            error={errors[`content.${key}`]}
                            onChange={(event) => {
                                const typed = plainNumber(event.target.value).replaceAll('.', '');
                                onChange({ ...value, [key]: typed === '' ? null : Number(typed) });
                            }}
                        />
                    ))}
                    <Select
                        label={t('questions.form.box')}
                        value={String(value.lines)}
                        options={([5, 10, 20, 30] as const).map((lines) => ({ value: String(lines), label: t.plural('questions.form.lines', lines) }))}
                        onChange={(event) => {
                            onChange({ ...value, lines: Number(event.target.value) });
                        }}
                    />
                </Grid>
                <TextArea
                    wide
                    dir="auto"
                    rows={3}
                    label={t('questions.form.template')}
                    hint={t('questions.form.template_hint')}
                    value={value.template ?? ''}
                    error={errors['content.template']}
                    onChange={(event) => {
                        onChange({ ...value, template: event.target.value === '' ? null : event.target.value });
                    }}
                />
                <EditorField
                    label={t('questions.form.grader_info')}
                    hint={t('questions.form.grader_info_hint')}
                    value={value.graderInfo ?? ''}
                    error={errors['content.graderInfo']}
                    onChange={(graderInfo) => {
                        onChange({ ...value, graderInfo });
                    }}
                />
            </Stack>
        </Card>
    );
}
