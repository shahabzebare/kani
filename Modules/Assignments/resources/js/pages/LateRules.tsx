import { router, useForm } from '@inertiajs/react';
import { useRef, useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Button, ButtonLink, Card, ConfirmDialog, CourseFrame, Form, IconButton, PageHeader, Row, Select, Stack, TextField, type CourseHeader } from '@/ui';

import { useLateWords } from '../components/lateWords';
import { fromSteps, toSteps, type DraftStep } from '../components/lateSteps';
import type { LateRules as Rules, LateRulesScope } from '../components/types';
import { useAssignmentT } from '../components/words';

import '../components/assignment.css';

interface LateRulesProps {
    /** Null for the university and its units. */
    readonly course: CourseHeader | null;
    readonly scope: LateRulesScope;
    readonly name: string;
    readonly own: Rules | null;
    /** What applies here without rules of its own. */
    readonly inherited: Rules | null;
    readonly action: string;
    readonly backUrl: string;
}

export default function LateRules({ course, scope, name, own, inherited, action, backUrl }: LateRulesProps): ReactNode {
    const t = useAssignmentT();
    const { number } = useFormat();
    const late = useLateWords();
    const [removing, setRemoving] = useState(false);
    const start = fromSteps((own ?? inherited)?.steps ?? []);
    const form = useForm<{ steps: readonly DraftStep[]; finalPercent: string }>(start);
    const nextKey = useRef(start.steps.length);
    const errors: Readonly<Partial<Record<'finalPercent' | `steps.${number}.${'upToMinutes' | 'percent'}`, string>>> = form.errors;
    const { steps, finalPercent } = form.data;

    const setSteps = (next: readonly DraftStep[]): void => {
        form.setData('steps', next);
    };
    const change = (key: number, changes: Partial<DraftStep>): void => {
        setSteps(steps.map((step) => (step.key === key ? { ...step, ...changes } : step)));
    };

    const sent = toSteps(form.data);
    const isComplete = finalPercent.trim() !== '' && steps.every(({ amount, percent }) => amount.trim() !== '' && percent.trim() !== '');
    const preview = isComplete ? [...sent.steps, { upToMinutes: null, percent: sent.finalPercent }] : [];

    const body = (
        <div className="k-assignment-form">
            <Stack>
                {own === null ? (
                    <Alert title={inherited === null ? t('assignments.late.nothing_here') : late.source(inherited)}>
                        {inherited === null ? t('assignments.late.nothing_here_text') : `${late.rules(inherited.steps)}. ${t('assignments.late.inherited_text')}`}
                    </Alert>
                ) : null}
                <Card title={t('assignments.late.rules')}>
                    <Form
                        onSubmit={() => {
                            form.transform(toSteps);
                            form.put(action, { preserveScroll: true });
                        }}
                    >
                        <p className="k-field__hint">{t('assignments.late.of_points')}</p>
                        {steps.map((step, index) => (
                            <fieldset className="k-late-step" key={step.key}>
                                <legend>{t('assignments.late.step', { number: number(index + 1) })}</legend>
                                <TextField
                                    type="number"
                                    min={1}
                                    label={t('assignments.late.until')}
                                    value={step.amount}
                                    error={errors[`steps.${index}.upToMinutes`]}
                                    onChange={(event) => {
                                        change(step.key, { amount: event.target.value });
                                    }}
                                />
                                <Select
                                    label={t('assignments.late.unit')}
                                    value={step.unit}
                                    options={(['minutes', 'hours', 'days'] as const).map((unit) => ({ value: unit, label: t(`assignments.time.${unit}_name`) }))}
                                    onChange={(event) => {
                                        const { value } = event.target;
                                        change(step.key, { unit: value === 'minutes' || value === 'hours' ? value : 'days' });
                                    }}
                                />
                                <TextField
                                    type="number"
                                    min={0}
                                    max={100}
                                    step="any"
                                    label={t('assignments.late.loses')}
                                    value={step.percent}
                                    error={errors[`steps.${index}.percent`]}
                                    onChange={(event) => {
                                        change(step.key, { percent: event.target.value });
                                    }}
                                />
                                <IconButton
                                    icon="trash"
                                    label={t('assignments.late.remove_step', { number: number(index + 1) })}
                                    onClick={() => {
                                        setSteps(steps.filter(({ key }) => key !== step.key));
                                    }}
                                />
                            </fieldset>
                        ))}
                        <div>
                            <Button
                                icon="plus"
                                size="sm"
                                disabled={steps.length >= 10}
                                onClick={() => {
                                    nextKey.current += 1;
                                    setSteps([...steps, { key: nextKey.current, amount: '', unit: 'days', percent: '' }]);
                                }}
                            >
                                {t('assignments.late.add_step')}
                            </Button>
                        </div>
                        <TextField
                            type="number"
                            min={0}
                            max={100}
                            step="any"
                            label={t(steps.length === 0 ? 'assignments.late.final_only' : 'assignments.late.final')}
                            value={finalPercent}
                            error={errors.finalPercent}
                            onChange={(event) => {
                                form.setData('finalPercent', event.target.value);
                            }}
                        />
                        {preview.length === 0 ? null : <p className="k-rules">{late.rules(preview)}</p>}
                        <p className="k-field__hint">{t('assignments.late.recalculates')}</p>
                        <Row>
                            <Button type="submit" variant="primary" disabled={!isComplete} busyLabel={form.processing && t('ui.saving')}>
                                {t('ui.save')}
                            </Button>
                            <ButtonLink variant="ghost" href={backUrl} prefetch={false}>
                                {t('assignments.late.back')}
                            </ButtonLink>
                            {own === null ? null : (
                                <Button
                                    variant="ghost"
                                    icon="trash"
                                    onClick={() => {
                                        setRemoving(true);
                                    }}
                                >
                                    {t('assignments.late.remove')}
                                </Button>
                            )}
                        </Row>
                    </Form>
                </Card>
            </Stack>
            <ConfirmDialog
                destructive
                open={removing}
                onClose={() => {
                    setRemoving(false);
                }}
                title={t('assignments.late.remove_title')}
                description={inherited === null ? t('assignments.late.remove_none') : t('assignments.late.remove_text', { rules: late.rules(inherited.steps) })}
                confirmLabel={t('assignments.late.remove')}
                onConfirm={() => {
                    setRemoving(false);
                    router.delete(action, { preserveScroll: true, preserveState: false });
                }}
            />
        </div>
    );

    return course === null ? (
        <Stack>
            <PageHeader title={t('assignments.late.title')} meta={<bdi>{name}</bdi>} />
            {body}
        </Stack>
    ) : (
        <CourseFrame course={course} title={t('assignments.late.title')} meta={scope === 'assignment' ? <bdi>{name}</bdi> : t('assignments.late.whole_course')}>
            {body}
        </CourseFrame>
    );
}
