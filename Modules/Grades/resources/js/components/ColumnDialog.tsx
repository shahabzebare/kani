import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Alert, Button, Checkbox, ChoiceGroup, Dialog, Form, Radio, Select, TextField } from '@/ui';

import type { Binding } from './binding';
import { categoryOptions } from './parts';
import { isCategory, type Gradebook, type ItemPart } from './types';
import { gradesUrl, partUrl } from './urls';
import { useGradesT } from './words';

interface ColumnDialogProps {
    readonly courseId: number;
    readonly gradebook: Gradebook;
    /** Null for a new column. */
    readonly column: ItemPart | null;
    /** Where a new column goes. */
    readonly categoryId: number;
    readonly onClose: () => void;
}

interface ColumnFields {
    name: string;
    maxPoints: string;
    passPoints: string;
    categoryId: string;
    weight: string;
    code: string;
    isExtraCredit: boolean;
    countsTowardsTotal: boolean;
    lockAt: string;
    maxChange: '' | 'keep' | 'rescale';
    reason: string;
}

/** A new column, or the settings of one. The name and the maximum of an activity are changed in the activity. */
export function ColumnDialog({ courseId, gradebook, column, categoryId, onClose }: ColumnDialogProps): ReactNode {
    const t = useGradesT();
    const isManual = column?.item.isManual ?? true;
    const form = useForm<ColumnFields>({
        name: column?.title ?? '',
        maxPoints: column?.item.maxPoints ?? '',
        passPoints: column?.item.passPoints ?? '',
        categoryId: String(column?.parentId ?? categoryId),
        weight: column?.weight ?? '',
        code: column?.item.code ?? '',
        isExtraCredit: column?.item.isExtraCredit ?? false,
        countsTowardsTotal: column?.item.countsTowardsTotal ?? true,
        lockAt: column?.item.lockAt ?? '',
        maxChange: '',
        reason: '',
    });
    const { data, errors } = form;
    const category = gradebook.parts.filter(isCategory).find(({ id }) => String(id) === data.categoryId);
    const changesMax = column !== null && isManual && data.maxPoints.trim() !== column.item.maxPoints;

    const set = (field: 'name' | 'maxPoints' | 'passPoints' | 'weight' | 'code' | 'lockAt' | 'reason'): Binding => ({
        value: data[field],
        error: errors[field],
        onChange: (event) => {
            form.setData(field, event.target.value);
        },
    });
    const submit = (): void => {
        const options = { preserveScroll: true, onSuccess: onClose };

        if (column === null) {
            form.post(gradesUrl(courseId, '/columns'), options);
        } else {
            form.put(partUrl(courseId, column), options);
        }
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={column === null ? t('grades.column.new') : t('grades.column.edit')}
            description={column === null ? t('grades.column.new_text') : column.title}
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
                {isManual ? (
                    <>
                        <TextField wide required maxLength={255} label={t('grades.field.name')} {...set('name')} />
                        <TextField required inputMode="decimal" dir="ltr" autoComplete="off" label={t('grades.field.max')} {...set('maxPoints')} />
                    </>
                ) : (
                    <Alert title={t('grades.column.from_activity')} />
                )}
                {changesMax ? (
                    <ChoiceGroup legend={t('grades.max_change')}>
                        <Radio
                            name="maxChange"
                            label={t('grades.max_change.keep')}
                            checked={data.maxChange === 'keep'}
                            onChange={() => {
                                form.setData('maxChange', 'keep');
                            }}
                        />
                        <Radio
                            name="maxChange"
                            label={t('grades.max_change.rescale')}
                            hint={t('grades.max_change.rescale_hint', { from: column.item.maxPoints, to: data.maxPoints })}
                            checked={data.maxChange === 'rescale'}
                            onChange={() => {
                                form.setData('maxChange', 'rescale');
                            }}
                        />
                        {errors.maxChange === undefined ? null : <Alert tone="danger" title={errors.maxChange} />}
                    </ChoiceGroup>
                ) : null}
                {changesMax && data.maxChange === 'rescale' ? <TextField wide maxLength={500} label={t('grades.reason')} hint={t('grades.reason_hint')} {...set('reason')} /> : null}
                {isManual ? <TextField inputMode="decimal" dir="ltr" autoComplete="off" label={t('grades.field.pass')} hint={t('grades.optional')} {...set('passPoints')} /> : null}
                <Select
                    label={t('grades.field.category')}
                    value={data.categoryId}
                    error={errors.categoryId}
                    options={categoryOptions(gradebook, t)}
                    onChange={(event) => {
                        form.setData('categoryId', event.target.value);
                    }}
                />
                {category?.category.aggregation === 'weighted' && !data.isExtraCredit ? (
                    <TextField inputMode="decimal" dir="ltr" autoComplete="off" label={t('grades.field.weight')} hint={t('grades.weight_hint')} {...set('weight')} />
                ) : null}
                <Checkbox
                    label={t('grades.field.counts')}
                    checked={data.countsTowardsTotal}
                    onChange={(event) => {
                        form.setData('countsTowardsTotal', event.target.checked);
                    }}
                />
                <Checkbox
                    label={t('grades.field.extra')}
                    hint={errors.isExtraCredit ?? t('grades.extra_hint')}
                    checked={data.isExtraCredit}
                    onChange={(event) => {
                        form.setData('isExtraCredit', event.target.checked);
                    }}
                />
                <TextField type="datetime-local" label={t('grades.field.lock_at')} hint={t('grades.lock_at_hint')} {...set('lockAt')} />
                <TextField dir="ltr" autoComplete="off" maxLength={32} label={t('grades.field.code')} hint={t('grades.code_hint')} {...set('code')} />
            </Form>
        </Dialog>
    );
}
