import { useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { plainNumber } from '@/lib/number';
import { Button, Form, Row, TextArea, TextField } from '@/ui';

import type { ReviewQuestion } from './types';
import { useQuizT } from './words';

import './exam.css';

interface MarkFormProps {
    readonly attemptId: number;
    readonly reviewed: ReviewQuestion;
}

/** Where a teacher marks one answer. What the computer has marked is only changed on request. */
export function MarkForm({ attemptId, reviewed }: MarkFormProps): ReactNode {
    const t = useQuizT();
    const { number } = useFormat();
    const { position, mark, maxMark, comment, revision, isManual } = reviewed;
    const form = useForm({ mark: mark === null ? '' : String(mark), comment: comment ?? '', revision: revision ?? 0 });
    const address = `/attempts/${attemptId}/questions/${position}/mark`;
    const errors: Readonly<Partial<Record<string, string>>> = form.errors;

    const [isOpen, setIsOpen] = useState(mark === null || isManual);

    const save = (typed: string | null): void => {
        form.transform((data) => ({ ...data, revision: revision ?? 0, mark: typed === null || typed.trim() === '' ? null : plainNumber(typed) }));
        form.put(address, { preserveScroll: true });
    };

    if (!isOpen) {
        return (
            <Row>
                <Button
                    size="sm"
                    icon="edit"
                    onClick={() => {
                        setIsOpen(true);
                    }}
                >
                    {t('quizzes.grading.change')}
                </Button>
            </Row>
        );
    }

    return (
        <div className="k-marking">
            <Form
                onSubmit={() => {
                    save(form.data.mark);
                }}
            >
                <div className="k-marking__points">
                    <TextField
                        dir="ltr"
                        inputMode="decimal"
                        autoComplete="off"
                        label={t('quizzes.grading.mark', { max: number(maxMark ?? 0, 3) })}
                        value={form.data.mark}
                        error={errors['mark']}
                        onChange={(event) => {
                            form.setData('mark', event.target.value);
                        }}
                    />
                </div>
                <TextArea
                    wide
                    dir="auto"
                    rows={2}
                    label={t('quizzes.grading.comment')}
                    value={form.data.comment}
                    error={errors['comment']}
                    onChange={(event) => {
                        form.setData('comment', event.target.value);
                    }}
                />
                <Row>
                    <Button type="submit" variant="primary" busyLabel={form.processing && t('ui.saving')}>
                        {t('ui.save')}
                    </Button>
                    {isManual ? (
                        <Button
                            variant="ghost"
                            onClick={() => {
                                form.setData('mark', '');
                                save(null);
                            }}
                        >
                            {t('quizzes.grading.clear')}
                        </Button>
                    ) : null}
                </Row>
            </Form>
        </div>
    );
}
