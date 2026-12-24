import { useForm } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { Alert, Button, Dialog, Select, Stack, TextField } from '@/ui';

import { categoryOptions, type BankCategory } from './types';
import { useQuestionT } from './words';

interface CategoryDialogProps {
    readonly courseId: number;
    readonly categories: readonly BankCategory[];
    /** Null makes a new one. */
    readonly category: BankCategory | null;
    readonly parentId: number | null;
    readonly onClose: () => void;
}

/** Everything inside a category. None of it can become its parent. */
function inside(categories: readonly BankCategory[], id: number): readonly number[] {
    return [id, ...categories.filter(({ parentId }) => parentId === id).flatMap((child) => inside(categories, child.id))];
}

export function CategoryDialog({ courseId, categories, category, parentId, onClose }: CategoryDialogProps): ReactNode {
    const t = useQuestionT();
    const form = useForm({ name: category?.name ?? '', parentId: String(parentId ?? '') });
    const errors: Readonly<Partial<Record<string, string>>> = form.errors;
    const banned = category === null ? [] : inside(categories, category.id);

    const save = (): void => {
        const options = { preserveScroll: true, onSuccess: onClose };
        form.transform((data) => ({ ...data, parentId: data.parentId === '' ? null : Number(data.parentId) }));

        if (category === null) {
            form.post(`/courses/${courseId}/question-categories`, options);
        } else {
            form.put(`/question-categories/${category.id}`, options);
        }
    };

    return (
        <Dialog
            open
            title={t(category === null ? 'questions.category_new' : 'questions.category_edit')}
            onClose={onClose}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button variant="primary" busyLabel={form.processing && t('ui.saving')} onClick={save}>
                        {t('ui.save')}
                    </Button>
                </>
            }
        >
            <Stack gap={4}>
                <TextField
                    wide
                    label={t('questions.category_name')}
                    maxLength={255}
                    value={form.data.name}
                    error={errors['name']}
                    onChange={(event) => {
                        form.setData('name', event.target.value);
                    }}
                />
                <Select
                    wide
                    label={t('questions.category_inside')}
                    value={form.data.parentId}
                    error={errors['parentId']}
                    options={[{ value: '', label: t('questions.category_top') }, ...categoryOptions(categories.filter(({ id }) => !banned.includes(id)))]}
                    onChange={(event) => {
                        form.setData('parentId', event.target.value);
                    }}
                />
            </Stack>
        </Dialog>
    );
}

interface DeleteCategoryProps {
    readonly categories: readonly BankCategory[];
    readonly category: BankCategory;
    readonly onClose: () => void;
}

export function DeleteCategory({ categories, category, onClose }: DeleteCategoryProps): ReactNode {
    const t = useQuestionT();
    const others = categories.filter(({ id }) => id !== category.id);
    const form = useForm({ moveTo: category.questions === 0 ? '' : String(others[0]?.id ?? '') });
    const errors: Readonly<Partial<Record<string, string>>> = form.errors;
    const problem = errors['category'] ?? errors['moveTo'];

    return (
        <Dialog
            open
            title={t('questions.category_delete_title', { name: category.name })}
            onClose={onClose}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button
                        variant="danger"
                        busyLabel={form.processing && t('ui.saving')}
                        onClick={() => {
                            form.delete(`/question-categories/${category.id}`, { preserveScroll: true, onSuccess: onClose });
                        }}
                    >
                        {t('questions.delete')}
                    </Button>
                </>
            }
        >
            <Stack gap={4}>
                {problem === undefined ? null : <Alert tone="danger" title={problem} />}
                <Select
                    wide
                    label={t('questions.category_move_to')}
                    value={form.data.moveTo}
                    options={[{ value: '', label: t('questions.category_is_empty') }, ...categoryOptions(others)]}
                    onChange={(event) => {
                        form.setData('moveTo', event.target.value);
                    }}
                />
            </Stack>
        </Dialog>
    );
}
