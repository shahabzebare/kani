import { router, useForm } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { Alert, Button, ConfirmDialog, Dialog, Form, Menu, TextField, type MenuItem } from '@/ui';

import { CategoryDialog } from './CategoryDialog';
import { ColumnDialog } from './ColumnDialog';
import { childrenOf, root } from './parts';
import { ReleaseDialog } from './ReleaseDialog';
import type { CategoryPart, Gradebook, ItemPart, Part } from './types';
import { partUrl } from './urls';
import { WeightsDialog } from './WeightsDialog';
import { useGradesT } from './words';

type Open =
    | { readonly kind: 'column'; readonly column: ItemPart | null; readonly categoryId: number }
    | { readonly kind: 'category'; readonly category: CategoryPart | null }
    | { readonly kind: 'weights'; readonly category: CategoryPart }
    | { readonly kind: 'release'; readonly part: Part; readonly canChoose: boolean }
    | { readonly kind: 'lock'; readonly column: ItemPart }
    | { readonly kind: 'delete'; readonly part: Part };

interface PartActions {
    readonly menu: (part: Part, canMove?: boolean) => ReactNode;
    readonly addColumn: () => void;
    readonly addCategory: () => void;
    readonly release: () => void;
    /** The open dialog and what went wrong. Goes once on the page. */
    readonly place: ReactNode;
}

/** What a teacher can do with a column or a category, for the gradebook and its setup. */
export function usePartActions(courseId: number, gradebook: Gradebook): PartActions {
    const t = useGradesT();
    const [open, setOpen] = useState<Open | null>(null);
    const [problem, setProblem] = useState<string>();
    const close = (): void => {
        setOpen(null);
    };
    const options = {
        preserveScroll: true,
        onStart: () => {
            setProblem(undefined);
        },
        onError: (errors: Readonly<Record<string, string>>) => {
            setProblem(Object.values(errors)[0]);
        },
    };

    const items = (part: Part, canMove: boolean): readonly MenuItem[] => {
        const siblings = gradebook.parts.filter(({ parentId }) => parentId === part.parentId && parentId !== null);
        const place = siblings.indexOf(part);
        const move = (up: boolean): void => {
            router.put(partUrl(courseId, part, '/position'), { up }, options);
        };

        return [
            {
                key: 'edit',
                label: t('ui.edit'),
                icon: 'edit',
                onSelect: () => {
                    setOpen(part.type === 'item' ? { kind: 'column', column: part, categoryId: part.parentId ?? 0 } : { kind: 'category', category: part });
                },
            },
            ...(part.type === 'category' && part.category.aggregation === 'weighted' && childrenOf(gradebook, part).length > 0
                ? [
                      {
                          key: 'weights',
                          label: t('grades.weights'),
                          icon: 'table',
                          onSelect: () => {
                              setOpen({ kind: 'weights', category: part });
                          },
                      } as const,
                  ]
                : []),
            ...(part.type === 'category'
                ? [
                      {
                          key: 'add',
                          label: t('grades.column.new'),
                          icon: 'plus',
                          onSelect: () => {
                              setOpen({ kind: 'column', column: null, categoryId: part.id });
                          },
                      } as const,
                  ]
                : []),
            {
                key: 'release',
                label: t('grades.release'),
                icon: 'megaphone',
                onSelect: () => {
                    setOpen({ kind: 'release', part, canChoose: false });
                },
            },
            ...(part.type === 'item'
                ? [
                      {
                          key: 'lock',
                          label: t(part.item.isLocked ? 'grades.unlock' : 'grades.lock'),
                          icon: 'lock',
                          onSelect: () => {
                              setOpen({ kind: 'lock', column: part });
                          },
                      } as const,
                  ]
                : []),
            ...(canMove && place > 0
                ? [
                      {
                          key: 'up',
                          label: t('grades.move_up'),
                          icon: 'move',
                          onSelect: () => {
                              move(true);
                          },
                      } as const,
                  ]
                : []),
            ...(canMove && place !== -1 && place < siblings.length - 1
                ? [
                      {
                          key: 'down',
                          label: t('grades.move_down'),
                          icon: 'move',
                          onSelect: () => {
                              move(false);
                          },
                      } as const,
                  ]
                : []),
            ...(part.parentId === null || part.item?.isManual === false
                ? []
                : [
                      {
                          key: 'delete',
                          label: t('grades.delete'),
                          icon: 'trash',
                          danger: true,
                          separated: true,
                          onSelect: () => {
                              setOpen({ kind: 'delete', part });
                          },
                      } as const,
                  ]),
        ];
    };

    return {
        menu: (part, canMove = false) => <Menu label={t('grades.actions_for', { name: part.title })} items={items(part, canMove)} />,
        addColumn: () => {
            setOpen({ kind: 'column', column: null, categoryId: root(gradebook).id });
        },
        addCategory: () => {
            setOpen({ kind: 'category', category: null });
        },
        release: () => {
            setOpen({ kind: 'release', part: root(gradebook), canChoose: true });
        },
        place: (
            <>
                {problem === undefined ? null : <Alert tone="danger" title={problem} />}
                {open?.kind === 'column' ? <ColumnDialog {...{ courseId, gradebook }} column={open.column} categoryId={open.categoryId} onClose={close} /> : null}
                {open?.kind === 'category' ? <CategoryDialog {...{ courseId, gradebook }} category={open.category} onClose={close} /> : null}
                {open?.kind === 'weights' ? <WeightsDialog {...{ courseId, gradebook }} category={open.category} onClose={close} /> : null}
                {open?.kind === 'release' ? <ReleaseDialog {...{ courseId, gradebook }} part={open.part} canChoose={open.canChoose} onClose={close} /> : null}
                {open?.kind === 'lock' ? <LockDialog courseId={courseId} column={open.column} onClose={close} /> : null}
                {open?.kind === 'delete' ? (
                    <ConfirmDialog
                        open
                        destructive
                        onClose={close}
                        title={t('grades.delete_title', { name: open.part.title })}
                        description={t(open.part.type === 'item' ? 'grades.delete_column_text' : 'grades.delete_category_text')}
                        confirmLabel={t('grades.delete')}
                        onConfirm={() => {
                            close();
                            router.delete(partUrl(courseId, open.part), options);
                        }}
                    />
                ) : null}
            </>
        ),
    };
}

interface LockDialogProps {
    readonly courseId: number;
    readonly column: ItemPart;
    readonly onClose: () => void;
}

function LockDialog({ courseId, column, onClose }: LockDialogProps): ReactNode {
    const t = useGradesT();
    const { isLocked } = column.item;
    const form = useForm({ isLocked: !isLocked, reason: '' });
    const label = t(isLocked ? 'grades.unlock' : 'grades.lock');
    const submit = (): void => {
        form.put(partUrl(courseId, column, '/lock'), { preserveScroll: true, onSuccess: onClose });
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={label}
            description={column.title}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button variant="primary" busyLabel={form.processing && t('ui.saving')} onClick={submit}>
                        {label}
                    </Button>
                </>
            }
        >
            <Form onSubmit={submit}>
                <p>{t(isLocked ? 'grades.unlock_text' : 'grades.lock_text')}</p>
                {isLocked ? (
                    <TextField
                        wide
                        maxLength={500}
                        label={t('grades.reason')}
                        hint={t('grades.reason_hint')}
                        value={form.data.reason}
                        error={form.errors.reason}
                        onChange={(event) => {
                            form.setData('reason', event.target.value);
                        }}
                    />
                ) : null}
            </Form>
        </Dialog>
    );
}
