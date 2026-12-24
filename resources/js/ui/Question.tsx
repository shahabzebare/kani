import { useId, type ReactNode } from 'react';

import { useFormat, useT } from '@/i18n';
import { cx } from '@/lib/cx';
import { countWords } from '@/lib/words';

import { Badge, type BadgeTone } from './Badge';
import { Button } from './Button';
import { Icon, type IconName } from './Icon';
import { Prose } from './Prose';

import './field.css';
import './quiz.css';

export type QuestionKind = 'single_choice' | 'multi_choice' | 'true_false' | 'short_answer' | 'numerical' | 'essay';

export type AnswerResult = 'correct' | 'partial' | 'incorrect' | 'not_answered' | 'needs_grading';

/** StudentQuestionData on the server. */
export interface StudentQuestion {
    readonly versionId: number;
    readonly kind: QuestionKind;
    /** Cleaned by the server. */
    readonly text: string;
    readonly options: readonly { readonly id: string; readonly text: string }[];
    readonly minWords: number | null;
    readonly maxWords: number | null;
    readonly lines: number | null;
    readonly template: string | null;
}

/** What a student answered. Null is no answer. */
export type Answer = { readonly choice: string } | { readonly choices: readonly string[] } | { readonly text: string };

/** AnswerKeyData on the server. */
export interface AnswerKey {
    readonly correctOptions: readonly string[];
    readonly acceptedTexts: readonly string[];
    readonly generalFeedback: string | null;
    readonly graderInfo: string | null;
}

const markers = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

function chosenIn(answer: Answer | null): readonly string[] {
    if (answer === null || 'text' in answer) {
        return [];
    }

    return 'choice' in answer ? [answer.choice] : answer.choices;
}

function textOf(answer: Answer | null): string {
    return answer !== null && 'text' in answer ? answer.text : '';
}

function useOptionLabel(kind: QuestionKind): (option: StudentQuestion['options'][number]) => ReactNode {
    const t = useT();

    // The server sends no words for these two, because it doesn't know the reader's language when it caches a question.
    return ({ id, text }) => (kind === 'true_false' ? t(id === 'true' ? 'question.true' : 'question.false') : <Prose html={text} />);
}

interface AnswerInputProps {
    readonly question: StudentQuestion;
    readonly value: Answer | null;
    readonly onChange: (answer: Answer | null) => void;
    /** The id of the question's text. */
    readonly labelledBy: string;
}

/** Where a student answers a question of any type. */
export function AnswerInput({ question, value, onChange, labelledBy }: AnswerInputProps): ReactNode {
    const text = (typed: string): void => {
        // Someone who deletes the starting text wants an empty box, and null would bring the text back.
        onChange(typed === '' && question.template === null ? null : { text: typed });
    };

    switch (question.kind) {
        case 'single_choice':
        case 'multi_choice':
        case 'true_false':
            return <Options question={question} value={value} onChange={onChange} labelledBy={labelledBy} />;
        case 'short_answer':
        case 'numerical':
            return (
                <div className="k-answer">
                    <input
                        className="k-input"
                        type="text"
                        dir="auto"
                        autoComplete="off"
                        autoCapitalize="off"
                        spellCheck={false}
                        maxLength={question.kind === 'numerical' ? 100 : 500}
                        aria-labelledby={labelledBy}
                        value={textOf(value)}
                        onChange={(event) => {
                            text(event.target.value);
                        }}
                    />
                </div>
            );
        case 'essay':
            return <Essay question={question} value={value} onText={text} labelledBy={labelledBy} />;
    }
}

function Options({ question, value, onChange, labelledBy }: AnswerInputProps): ReactNode {
    const t = useT();
    const name = useId();
    const label = useOptionLabel(question.kind);
    const isMultiple = question.kind === 'multi_choice';
    const chosen = chosenIn(value);

    const toggle = (id: string, isChecked: boolean): void => {
        if (!isMultiple) {
            onChange({ choice: id });

            return;
        }

        const choices = isChecked ? [...chosen, id] : chosen.filter((other) => other !== id);
        onChange(choices.length === 0 ? null : { choices });
    };

    return (
        <div className="k-answer">
            <fieldset className="k-options" aria-labelledby={labelledBy}>
                {question.options.map((option, index) => (
                    <label key={option.id} className="k-option">
                        <input
                            type={isMultiple ? 'checkbox' : 'radio'}
                            name={name}
                            value={option.id}
                            checked={chosen.includes(option.id)}
                            onChange={(event) => {
                                toggle(option.id, event.target.checked);
                            }}
                        />
                        <span className="k-option__marker" aria-hidden="true">
                            {markers.charAt(index)}
                        </span>
                        <span className="k-option__text">{label(option)}</span>
                    </label>
                ))}
            </fieldset>
            {isMultiple || chosen.length === 0 ? null : (
                <Button
                    variant="ghost"
                    size="sm"
                    onClick={() => {
                        onChange(null);
                    }}
                >
                    {t('question.clear')}
                </Button>
            )}
        </div>
    );
}

interface EssayProps {
    readonly question: StudentQuestion;
    readonly value: Answer | null;
    readonly onText: (text: string) => void;
    readonly labelledBy: string;
}

function Essay({ question, value, onText, labelledBy }: EssayProps): ReactNode {
    const t = useT();
    const { number } = useFormat();
    const { minWords: min, maxWords: max } = question;
    const text = value === null ? (question.template ?? '') : textOf(value);
    const words = countWords(text);
    const isOver = max !== null && words > max;

    return (
        <div className="k-answer">
            <textarea
                className="k-textarea"
                dir="auto"
                rows={question.lines ?? 10}
                maxLength={50_000}
                aria-labelledby={labelledBy}
                value={text}
                onChange={(event) => {
                    onText(event.target.value);
                }}
            />
            <span className={isOver ? 'k-field__error' : 'k-field__hint'}>
                {t.plural('question.words', words)}
                {min === null || max === null ? null : ` · ${t('question.words_between', { min: number(min), max: number(max) })}`}
                {min === null || max !== null ? null : ` · ${t('question.words_least', { min: number(min) })}`}
                {min !== null || max === null ? null : ` · ${t('question.words_most', { max: number(max) })}`}
            </span>
        </div>
    );
}

const results = {
    correct: { tone: 'success', icon: 'check' },
    partial: { tone: 'info', icon: 'check' },
    incorrect: { tone: 'danger', icon: 'close' },
    not_answered: { tone: 'neutral', icon: 'info' },
    needs_grading: { tone: 'warning', icon: 'clock' },
} as const satisfies Record<AnswerResult, { readonly tone: BadgeTone; readonly icon: IconName }>;

export function ResultBadge({ result }: { readonly result: AnswerResult }): ReactNode {
    const t = useT();

    return <Badge {...results[result]}>{t(`question.result.${result}`)}</Badge>;
}

interface AnswerReviewProps {
    readonly question: StudentQuestion;
    readonly answer: Answer | null;
    /** Only where the right answer may be seen. */
    readonly answerKey?: AnswerKey | null;
}

/** An answer that can't be changed any more, with the right one if there is a key. */
export function AnswerReview({ question, answer, answerKey = null }: AnswerReviewProps): ReactNode {
    const t = useT();
    const label = useOptionLabel(question.kind);
    const chosen = chosenIn(answer);

    if (question.options.length > 0) {
        return (
            <ul className="k-options">
                {question.options.map((option, index) => {
                    const isChosen = chosen.includes(option.id);
                    const isRight = answerKey?.correctOptions.includes(option.id) === true;

                    return (
                        <li key={option.id} className="k-option k-option--fixed" data-chosen={isChosen}>
                            <span className="k-option__marker" aria-hidden="true">
                                {markers.charAt(index)}
                            </span>
                            <span className="k-option__text">{label(option)}</span>
                            {isChosen ? <Badge>{t('question.chosen')}</Badge> : null}
                            {isRight ? (
                                <Badge tone="success" icon="check">
                                    {t('question.right')}
                                </Badge>
                            ) : null}
                        </li>
                    );
                })}
            </ul>
        );
    }

    return (
        <div className="k-answer">
            <p className={cx('k-answer__text', answer === null && 'k-field__hint')} dir="auto">
                {answer === null ? t('question.no_answer') : textOf(answer)}
            </p>
            {answerKey === null || answerKey.acceptedTexts.length === 0 ? null : (
                <p className="k-field__hint">
                    <Icon name="check" size="sm" /> {t('question.accepted', { answers: answerKey.acceptedTexts.join(' · ') })}
                </p>
            )}
        </div>
    );
}
