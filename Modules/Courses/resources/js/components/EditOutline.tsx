import { router } from '@inertiajs/react';
import { useEffect, useRef, useState, type ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { cx } from '@/lib/cx';
import { ActivityText, Alert, AppLink, Badge, Button, ConfirmDialog, Icon, IconButton, Menu, Prose, Row, Stack, type MenuItem } from '@/ui';

import { AddDialog } from './AddDialog';
import { withItem, withMovedItem, withMovedSection, withoutItem, withoutSection, withSection } from './changes';
import { itemMeta, typeIcon } from './items';
import { MoveItemDialog, MoveSectionDialog } from './MoveDialog';
import { SectionDialog } from './SectionDialog';
import { currentSectionId, useSectionNames } from './sections';
import type { CoursePageProps, OutlineItem, OutlineSection } from './types';
import { useDrag, type Dragged, type Drop } from './useDrag';
import { useCourseT } from './words';

import './edit.css';

type Open =
    | { readonly kind: 'add' | 'edit' | 'move' | 'delete'; readonly section: OutlineSection }
    | { readonly kind: 'move-item'; readonly item: OutlineItem };

type Change = (props: CoursePageProps) => Partial<CoursePageProps>;

/** Stays where the teacher is, and lets several changes run at the same time. */
const inPlace = { preserveScroll: true, async: true } as const;

/** Where to scroll back to after a form. Lost with the tab, which is fine. */
const lastSection = 'kani.course.section';

function put(url: string, data: Record<string, number | boolean>, change: Change): void {
    router.optimistic<CoursePageProps>(change).put(url, data, inPlace);
}

function moveItem(id: number, sectionId: number, position: number): void {
    put(`/content/${id}/position`, { sectionId, position }, ({ sections }) => ({ sections: withMovedItem(sections, id, sectionId, position) }));
}

function moveSection(id: number, position: number): void {
    put(`/sections/${id}/position`, { position }, ({ sections }) => ({ sections: withMovedSection(sections, id, position) }));
}

function deleteSection(id: number): void {
    router.optimistic<CoursePageProps>(({ sections }) => ({ sections: withoutSection(sections, id) })).delete(`/sections/${id}`, inPlace);
}

function onDrop({ kind, id }: Dragged, { sectionId, place }: Drop): void {
    if (kind === 'item') {
        moveItem(id, sectionId, place);
    } else {
        moveSection(id, place);
    }
}

function remember(sectionId: number): void {
    sessionStorage.setItem(lastSection, String(sectionId));
}

/** The course page while a teacher builds it. */
export function EditOutline({ course, sections, highlightedSectionId, startsOn, today, types }: CoursePageProps): ReactNode {
    const t = useCourseT();
    const format = useFormat();
    const names = useSectionNames(startsOn);
    const root = useRef<HTMLDivElement>(null);
    const [open, setOpen] = useState<Open | null>(null);
    const [closed, setClosed] = useState<ReadonlySet<number>>(new Set());
    const current = currentSectionId({ sections, highlightedSectionId, startsOn, today });
    const { drag, handle } = useDrag({
        onDrop,
        onPress: ({ kind, id }) => {
            const section = sections.find((row) => (kind === 'section' ? row.id === id : row.items.some((item) => item.id === id)));
            const item = section?.items.find((row) => row.id === id);

            if (kind === 'section' && section !== undefined) {
                setOpen({ kind: 'move', section });
            } else if (item !== undefined) {
                setOpen({ kind: 'move-item', item });
            }
        },
    });

    const close = (): void => {
        setOpen(null);
    };

    useEffect(() => {
        const id = sessionStorage.getItem(lastSection);
        sessionStorage.removeItem(lastSection);

        if (id !== null) {
            root.current?.querySelector(`[data-section="${id}"]`)?.scrollIntoView({ block: 'start' });
        }
    }, []);

    const sectionMenu = (section: OutlineSection): readonly MenuItem[] => {
        const { id, isVisible } = section;
        const highlighted = id === highlightedSectionId;
        const edit: MenuItem = {
            key: 'edit',
            label: t('courses.edit_section'),
            icon: 'edit',
            onSelect: () => {
                setOpen({ kind: 'edit', section });
            },
        };

        if (section.number === 0) {
            return [edit];
        }

        return [
            edit,
            {
                key: 'highlight',
                label: t(highlighted ? 'courses.unhighlight' : 'courses.highlight'),
                icon: 'flag',
                onSelect: () => {
                    put(`/sections/${id}/highlighted`, { highlighted: !highlighted }, () => ({ highlightedSectionId: highlighted ? null : id }));
                },
            },
            {
                key: 'visible',
                label: t(isVisible ? 'courses.hide' : 'courses.show'),
                icon: isVisible ? 'lock' : 'check',
                onSelect: () => {
                    put(`/sections/${id}/visible`, { visible: !isVisible }, (props) => ({ sections: withSection(props.sections, id, { isVisible: !isVisible }) }));
                },
            },
            {
                key: 'move',
                label: t('courses.move_to'),
                icon: 'move',
                onSelect: () => {
                    setOpen({ kind: 'move', section });
                },
            },
            {
                key: 'delete',
                label: t('courses.delete'),
                icon: 'trash',
                danger: true,
                separated: true,
                onSelect: () => {
                    if (section.items.length === 0) {
                        deleteSection(id);
                    } else {
                        setOpen({ kind: 'delete', section });
                    }
                },
            },
        ];
    };

    const itemMenu = (item: OutlineItem, section: OutlineSection): readonly MenuItem[] => {
        const { id, isVisible } = item;

        return [
            // An item's own link opens its form too, and that link remembers the place.
            {
                key: 'edit',
                label: t('ui.edit'),
                icon: 'edit',
                onSelect: () => {
                    remember(section.id);
                    router.visit(item.editUrl);
                },
            },
            {
                key: 'visible',
                label: t(isVisible ? 'courses.hide' : 'courses.show'),
                icon: isVisible ? 'lock' : 'check',
                onSelect: () => {
                    put(`/content/${id}/visible`, { visible: !isVisible }, (props) => ({ sections: withItem(props.sections, id, { isVisible: !isVisible }) }));
                },
            },
            {
                key: 'move',
                label: t('courses.move_to'),
                icon: 'move',
                onSelect: () => {
                    setOpen({ kind: 'move-item', item });
                },
            },
            {
                key: 'duplicate',
                label: t('courses.duplicate'),
                icon: 'copy',
                onSelect: () => {
                    router.post(`/content/${id}/duplicate`, {}, inPlace);
                },
            },
            {
                key: 'delete',
                label: t('courses.delete'),
                icon: 'trash',
                danger: true,
                separated: true,
                onSelect: () => {
                    router.optimistic<CoursePageProps>((props) => ({ sections: withoutItem(props.sections, id) })).delete(`/content/${id}`, inPlace);
                },
            },
        ];
    };

    const line = (kind: Dragged['kind'], id: number | null, sectionId = 0): ReactNode =>
        drag?.dragged.kind === kind && drag.drop?.beforeId === id && drag.drop.sectionId === sectionId ? <div className="k-drop-line" /> : null;

    return (
        <Stack>
            <Alert title={t('courses.editing_title')} icon="edit">
                {t('courses.editing_text')} {t('courses.drag_hint')}
            </Alert>
            <div className={cx('k-edit', drag !== null && 'k-edit--dragging')} ref={root}>
                {sections.map((section) => {
                    const title = names.title(section);
                    const dates = names.dates(section);
                    const isOpen = !closed.has(section.id);

                    return (
                        <div key={section.id}>
                            {line('section', section.id)}
                            <section
                                className={cx(
                                    'k-edit-section',
                                    section.id === current && 'k-edit-section--current',
                                    drag?.dragged.kind === 'section' && drag.dragged.id === section.id && 'k-edit--moving',
                                )}
                                data-section={section.id}
                                aria-label={title}
                            >
                                <div className="k-edit-section__head">
                                    {section.number === 0 ? null : (
                                        <IconButton
                                            icon="handle"
                                            className="k-handle"
                                            label={t('courses.move_title', { name: title })}
                                            {...handle({ kind: 'section', id: section.id })}
                                        />
                                    )}
                                    <h2 className="k-edit-section__title">
                                        <button
                                            type="button"
                                            className="k-edit-section__toggle"
                                            aria-expanded={isOpen}
                                            onClick={() => {
                                                setClosed((before) => (isOpen ? new Set([...before, section.id]) : new Set([...before].filter((id) => id !== section.id))));
                                            }}
                                        >
                                            <ActivityText title={title} meta={dates ?? ''} />
                                            <Icon name="chevron-down" />
                                        </button>
                                    </h2>
                                    {section.id === highlightedSectionId ? <Badge tone="info">{t('courses.highlighted')}</Badge> : null}
                                    {section.isVisible ? null : <Badge icon="lock">{t('ui.hidden')}</Badge>}
                                    <Menu label={t('courses.section_actions', { name: title })} items={sectionMenu(section)} />
                                </div>
                                {isOpen ? (
                                    <>
                                        {section.summary === null || section.summary === '' ? null : (
                                            <div className="k-edit-section__summary">
                                                <Prose html={section.summary} />
                                            </div>
                                        )}
                                        {section.items.map((item) => (
                                            <div key={item.id}>
                                                {line('item', item.id, section.id)}
                                                <div
                                                    className={cx('k-edit-item', drag?.dragged.kind === 'item' && drag.dragged.id === item.id && 'k-edit--moving')}
                                                    data-item={item.id}
                                                >
                                                    <IconButton
                                                        icon="handle"
                                                        className="k-handle"
                                                        label={t('courses.move_title', { name: item.title })}
                                                        {...handle({ kind: 'item', id: item.id })}
                                                    />
                                                    <AppLink
                                                        className="k-edit-item__link"
                                                        href={item.editUrl}
                                                        prefetch={false}
                                                        onClick={() => {
                                                            remember(section.id);
                                                        }}
                                                    >
                                                        <Icon name={typeIcon(types, item.type)} />
                                                        <ActivityText title={item.title} meta={itemMeta(item, types, t, format)} />
                                                    </AppLink>
                                                    {item.isVisible ? null : <Badge icon="lock">{t('ui.hidden')}</Badge>}
                                                    <Menu label={t('courses.section_actions', { name: item.title })} items={itemMenu(item, section)} />
                                                </div>
                                            </div>
                                        ))}
                                        {line('item', null, section.id)}
                                        <div className="k-edit-section__foot">
                                            <Button
                                                variant="ghost"
                                                icon="plus"
                                                aria-label={t('courses.add_content_to', { section: title })}
                                                onClick={() => {
                                                    setOpen({ kind: 'add', section });
                                                }}
                                            >
                                                {t('courses.add_content')}
                                            </Button>
                                        </div>
                                    </>
                                ) : null}
                            </section>
                        </div>
                    );
                })}
                {line('section', null)}
            </div>
            <Row between>
                <Button
                    icon="plus"
                    onClick={() => {
                        router.post(`/courses/${course.id}/sections`, {}, inPlace);
                    }}
                >
                    {t('courses.add_section')}
                </Button>
                <AppLink href={`/courses/${course.id}/bin`}>{t('courses.bin.title')}</AppLink>
            </Row>
            {open?.kind === 'add' ? (
                <AddDialog
                    sectionId={open.section.id}
                    sectionTitle={names.title(open.section)}
                    types={types}
                    onClose={close}
                    onChoose={() => {
                        remember(open.section.id);
                    }}
                />
            ) : null}
            {open?.kind === 'edit' ? <SectionDialog section={open.section} names={names} onClose={close} /> : null}
            {open?.kind === 'move' ? (
                <MoveSectionDialog
                    section={open.section}
                    sections={sections}
                    names={names}
                    onClose={close}
                    onMove={(place) => {
                        close();
                        moveSection(open.section.id, place);
                    }}
                />
            ) : null}
            {open?.kind === 'move-item' ? (
                <MoveItemDialog
                    item={open.item}
                    sections={sections}
                    names={names}
                    onClose={close}
                    onMove={(sectionId, place) => {
                        close();
                        moveItem(open.item.id, sectionId, place);
                    }}
                />
            ) : null}
            {open?.kind === 'delete' ? (
                <ConfirmDialog
                    open
                    destructive
                    onClose={close}
                    title={t('courses.delete_section_title', { name: names.title(open.section) })}
                    description={t('courses.delete_section_text')}
                    confirmLabel={t('courses.delete')}
                    onConfirm={() => {
                        close();
                        deleteSection(open.section.id);
                    }}
                />
            ) : null}
        </Stack>
    );
}
