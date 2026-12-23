import { useState, type ReactNode } from 'react';

import { Button, Dialog, Select, Stack } from '@/ui';

import type { SectionNames } from './sections';
import type { OutlineItem, OutlineSection } from './types';
import { useCourseT } from './words';

interface MoveItemDialogProps {
    readonly item: OutlineItem;
    readonly sections: readonly OutlineSection[];
    readonly names: SectionNames;
    readonly onClose: () => void;
    readonly onMove: (sectionId: number, place: number) => void;
}

/** Moves without dragging, for keyboards, screen readers and long courses. */
export function MoveItemDialog({ item, sections, names, onClose, onMove }: MoveItemDialogProps): ReactNode {
    const t = useCourseT();
    const from = sections.find(({ items }) => items.some(({ id }) => id === item.id));
    const [sectionId, setSectionId] = useState(from?.id ?? 0);
    const [place, setPlace] = useState(from?.items.findIndex(({ id }) => id === item.id) ?? 0);
    const others = (id: number): readonly OutlineItem[] => sections.find((section) => section.id === id)?.items.filter((row) => row.id !== item.id) ?? [];

    return (
        <MoveForm title={item.title} onClose={onClose} onMove={() => {
            onMove(sectionId, place);
        }}>
            <Select
                wide
                label={t('courses.move_section')}
                value={sectionId}
                options={sections.map((section) => ({ value: String(section.id), label: names.title(section) }))}
                onChange={(event) => {
                    const id = Number(event.target.value);
                    setSectionId(id);
                    setPlace(others(id).length);
                }}
            />
            <Select
                wide
                label={t('courses.move_place')}
                value={place}
                options={[
                    { value: '0', label: t('courses.move_top') },
                    ...others(sectionId).map(({ title }, index) => ({ value: String(index + 1), label: t('courses.move_after', { name: title }) })),
                ]}
                onChange={(event) => {
                    setPlace(Number(event.target.value));
                }}
            />
        </MoveForm>
    );
}

interface MoveSectionDialogProps {
    readonly section: OutlineSection;
    readonly sections: readonly OutlineSection[];
    readonly names: SectionNames;
    readonly onClose: () => void;
    readonly onMove: (place: number) => void;
}

export function MoveSectionDialog({ section, sections, names, onClose, onMove }: MoveSectionDialogProps): ReactNode {
    const t = useCourseT();
    const [place, setPlace] = useState(section.number);

    return (
        <MoveForm title={names.title(section)} onClose={onClose} onMove={() => {
            onMove(place);
        }}>
            <Select
                wide
                label={t('courses.move_place')}
                value={place}
                options={sections
                    .filter(({ id }) => id !== section.id)
                    .map((other, index) => ({ value: String(index + 1), label: t('courses.move_after', { name: names.title(other) }) }))}
                onChange={(event) => {
                    setPlace(Number(event.target.value));
                }}
            />
        </MoveForm>
    );
}

interface MoveFormProps {
    readonly title: string;
    readonly onClose: () => void;
    readonly onMove: () => void;
    readonly children: ReactNode;
}

function MoveForm({ title, onClose, onMove, children }: MoveFormProps): ReactNode {
    const t = useCourseT();

    return (
        <Dialog
            open
            onClose={onClose}
            title={t('courses.move_title', { name: title })}
            actions={
                <>
                    <Button onClick={onClose}>{t('ui.cancel')}</Button>
                    <Button variant="primary" onClick={onMove}>
                        {t('courses.move')}
                    </Button>
                </>
            }
        >
            <Stack gap={4}>{children}</Stack>
        </Dialog>
    );
}
