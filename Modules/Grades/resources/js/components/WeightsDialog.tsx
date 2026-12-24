import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Alert, Button, Dialog, Form, TextField } from '@/ui';

import { childrenOf } from './parts';
import type { CategoryPart, Gradebook, Part } from './types';
import { partUrl } from './urls';
import { typedNumber } from './western';
import { useGradesT } from './words';

interface WeightsDialogProps {
    readonly courseId: number;
    readonly gradebook: Gradebook;
    readonly category: CategoryPart;
    readonly onClose: () => void;
}

const key = ({ type, id }: Part): string => `${type}${id}`;

/** All weights of one category side by side, with what they add up to. */
export function WeightsDialog({ courseId, gradebook, category, onClose }: WeightsDialogProps): ReactNode {
    const t = useGradesT();
    const { number } = useFormat();
    const parts = childrenOf(gradebook, category).filter(({ item }) => item === null || (item.countsTowardsTotal && !item.isExtraCredit));
    const form = useForm<{ weights: Record<string, string> }>({ weights: Object.fromEntries(parts.map((part) => [key(part), part.weight ?? ''])) });
    const { weights } = form.data;
    const sum = Object.values(weights).reduce((total, weight) => total + typedNumber(weight), 0);
    // A weight can only be refused for one reason, so one text is enough.
    const [problem] = Object.values<string>(form.errors);

    const submit = (): void => {
        form.transform((data) => ({ weights: Object.fromEntries(Object.entries(data.weights).filter(([, weight]) => weight.trim() !== '')) }));
        form.put(partUrl(courseId, category, '/weights'), { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={t('grades.weights')}
            description={category.title}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button variant="primary" busyLabel={form.processing && t('ui.saving')} onClick={submit}>
                        {t('ui.save')}
                    </Button>
                </>
            }
        >
            <Form onSubmit={submit}>
                {problem === undefined ? null : <Alert tone="danger" title={problem} />}
                {parts.map((part) => (
                    <TextField
                        key={key(part)}
                        label={part.title}
                        inputMode="decimal"
                        dir="ltr"
                        autoComplete="off"
                        value={weights[key(part)] ?? ''}
                        onChange={(event) => {
                            form.setData('weights', { ...weights, [key(part)]: event.target.value });
                        }}
                    />
                ))}
                <Alert tone={sum === 100 ? 'success' : 'info'} title={t('grades.weights_sum', { sum: number(sum) })}>
                    {sum === 100 ? undefined : t('grades.weights_sum_text')}
                </Alert>
            </Form>
        </Dialog>
    );
}
