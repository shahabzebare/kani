import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Button, ChoiceGroup, Dialog, Form, Radio, Select, TextField } from '@/ui';

import type { Binding } from './binding';
import { categoryOptions, root, within } from './parts';
import type { Aggregation, CategoryPart, Gradebook } from './types';
import { gradesUrl, partUrl } from './urls';
import { useGradesT } from './words';

interface CategoryDialogProps {
    readonly courseId: number;
    readonly gradebook: Gradebook;
    /** Null for a new category. The course total has no name, weight or category around it. */
    readonly category: CategoryPart | null;
    readonly onClose: () => void;
}

interface CategoryFields {
    name: string;
    parentId: string;
    aggregation: Aggregation;
    weight: string;
    dropLowest: string;
}

export function CategoryDialog({ courseId, gradebook, category, onClose }: CategoryDialogProps): ReactNode {
    const t = useGradesT();
    const top = root(gradebook);
    const isTop = category === top;
    const form = useForm<CategoryFields>({
        name: isTop ? '' : (category?.title ?? ''),
        parentId: String(category?.parentId ?? top.id),
        aggregation: category?.category.aggregation ?? 'points',
        weight: category?.weight ?? '',
        dropLowest: String(category?.category.dropLowest ?? 0),
    });
    const { data, errors } = form;
    const parent = gradebook.parts.find(({ type, id }) => type === 'category' && String(id) === data.parentId);

    const set = (field: 'name' | 'weight' | 'dropLowest'): Binding => ({
        value: data[field],
        error: errors[field],
        onChange: (event) => {
            form.setData(field, event.target.value);
        },
    });
    const submit = (): void => {
        const options = { preserveScroll: true, onSuccess: onClose };
        // An empty number means none.
        form.transform((fields) => ({ ...fields, dropLowest: fields.dropLowest.trim() === '' ? '0' : fields.dropLowest }));

        if (category === null) {
            form.post(gradesUrl(courseId, '/categories'), options);
        } else {
            form.put(partUrl(courseId, category), options);
        }
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={category === null ? t('grades.category.new') : t('grades.category.edit')}
            description={category?.title}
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
                {isTop ? null : (
                    <>
                        <TextField wide required maxLength={255} label={t('grades.field.name')} {...set('name')} />
                        <Select
                            label={t('grades.field.category')}
                            value={data.parentId}
                            error={errors.parentId}
                            options={categoryOptions(gradebook, t, category === null ? [] : within(gradebook, category), true)}
                            onChange={(event) => {
                                form.setData('parentId', event.target.value);
                            }}
                        />
                        {parent?.category?.aggregation === 'weighted' ? (
                            <TextField inputMode="decimal" dir="ltr" autoComplete="off" label={t('grades.field.weight')} hint={t('grades.weight_hint')} {...set('weight')} />
                        ) : null}
                    </>
                )}
                <ChoiceGroup legend={t('grades.field.aggregation')}>
                    {(['points', 'weighted'] as const).map((aggregation) => (
                        <Radio
                            key={aggregation}
                            name="aggregation"
                            label={t(`grades.aggregation.${aggregation}`)}
                            hint={t(`grades.aggregation.${aggregation}_hint`)}
                            checked={data.aggregation === aggregation}
                            onChange={() => {
                                form.setData('aggregation', aggregation);
                            }}
                        />
                    ))}
                </ChoiceGroup>
                <TextField inputMode="numeric" dir="ltr" autoComplete="off" label={t('grades.field.drop')} hint={t('grades.drop_hint')} {...set('dropLowest')} />
            </Form>
        </Dialog>
    );
}
