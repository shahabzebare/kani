import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { AnswerReview, AppLink, Badge, Code, Details, Prose, Row } from '@/ui';

import { isKnownType, itemTones, openStatuses, type ImportItem } from './importTypes';
import { useQuestionT } from './words';

/** What Moodle calls a type, in the language of the reader when we have a name for it. */
export function SourceType({ type }: { readonly type: string }): ReactNode {
    const t = useQuestionT();

    return isKnownType(type) ? t(`questions.import.type.${type}`) : <Code>{type}</Code>;
}

interface ImportItemsProps {
    readonly items: readonly ImportItem[];
    /** Undefined once the questions are in the bank. */
    readonly onChoose: ((item: ImportItem, isWanted: boolean) => void) | undefined;
}

export function ImportItems({ items, onChoose }: ImportItemsProps): ReactNode {
    const t = useQuestionT();
    const { number } = useFormat();

    return (
        <ul className="k-import">
            {items.map((item) => (
                <li key={item.id} className="k-import__item">
                    <div className="k-bank__name">
                        {onChoose !== undefined && openStatuses.includes(item.status) ? (
                            <label className="k-choice">
                                <input
                                    type="checkbox"
                                    aria-label={t('questions.import.take', { name: item.name })}
                                    checked={item.isWanted}
                                    onChange={(event) => {
                                        onChoose(item, event.target.checked);
                                    }}
                                />
                            </label>
                        ) : null}
                        <strong>
                            <bdi>{item.name}</bdi>
                        </strong>
                    </div>
                    <Row gap={2}>
                        <Badge tone={itemTones[item.status]}>{t(`questions.import.status.${item.status}`)}</Badge>
                        <span className="k-field__hint">
                            {item.kind === null ? <SourceType type={item.sourceType} /> : t(`question.kind.${item.kind}`)}
                            {' · '}
                            {t('questions.import.where', { number: number(item.position), line: number(item.line) })}
                            {item.category === null ? null : (
                                <>
                                    {' · '}
                                    <bdi>{item.category}</bdi>
                                </>
                            )}
                        </span>
                    </Row>
                    {item.notes.length === 0 ? null : (
                        <ul className="k-import__notes">
                            {item.notes.map(({ code, params }) => (
                                <li key={code + Object.values(params).join(' ')}>{t(`questions.import.note.${code}`, params)}</li>
                            ))}
                        </ul>
                    )}
                    {item.duplicateOf === null ? null : <AppLink href={`/questions/${item.duplicateOf}`}>{t('questions.import.see_duplicate')}</AppLink>}
                    {item.questionId === null ? null : <AppLink href={`/questions/${item.questionId}`}>{t('questions.import.see_question')}</AppLink>}
                    {item.question === null ? null : (
                        <details className="k-import__question">
                            <summary>{t('questions.import.look')}</summary>
                            <Prose html={item.question.text} />
                            <AnswerReview question={item.question} answer={null} answerKey={item.answerKey} />
                            <Details
                                items={[
                                    { key: 'general', label: t('questions.form.explanation'), html: item.answerKey?.generalFeedback },
                                    { key: 'grader', label: t('questions.form.grader_info'), html: item.answerKey?.graderInfo },
                                ].flatMap(({ key, label, html }) => (typeof html === 'string' ? [{ key, label, value: <Prose html={html} /> }] : []))}
                            />
                        </details>
                    )}
                </li>
            ))}
        </ul>
    );
}
