import { useState, type ReactNode } from 'react';

import { AppLink, Button, Dialog, Icon, Stack, TextField } from '@/ui';

import { typeIcon } from './items';
import type { ItemType } from './types';
import { useCourseT } from './words';

interface AddDialogProps {
    readonly sectionId: number;
    readonly sectionTitle: string;
    readonly types: readonly ItemType[];
    readonly onClose: () => void;
    readonly onChoose: () => void;
}

/** What a teacher can add. Each choice opens the form of that type. */
export function AddDialog({ sectionId, sectionTitle, types, onClose, onChoose }: AddDialogProps): ReactNode {
    const t = useCourseT();
    const [search, setSearch] = useState('');
    const wanted = search.trim().toLowerCase();
    const found = types.filter(({ label, description }) => `${label} ${description}`.toLowerCase().includes(wanted));
    const groups = [
        { key: 'resource', title: t('courses.resources') },
        { key: 'activity', title: t('courses.activities') },
    ].map((group) => ({ ...group, types: found.filter((type) => type.group === group.key) }));

    return (
        <Dialog
            open
            onClose={onClose}
            title={t('courses.add_content_to', { section: sectionTitle })}
            actions={<Button onClick={onClose}>{t('ui.cancel')}</Button>}
        >
            <Stack gap={4}>
                {/* A search box for a handful of choices only gets in the way. */}
                {types.length > 6 ? (
                    <TextField
                        wide
                        type="search"
                        label={t('courses.search_types')}
                        value={search}
                        onChange={(event) => {
                            setSearch(event.target.value);
                        }}
                    />
                ) : null}
                {found.length === 0 ? <p>{t('ui.no_results')}</p> : null}
                {groups.map((group) =>
                    group.types.length === 0 ? null : (
                        <section key={group.key} className="k-types">
                            <h3 className="k-types__title">{group.title}</h3>
                            {group.types.map((type) => (
                                <AppLink key={type.key} className="k-type" href={`/sections/${sectionId}/add/${type.key}`} prefetch={false} onClick={onChoose}>
                                    <Icon name={typeIcon(types, type.key)} />
                                    <span>
                                        <span className="k-type__name">{type.label}</span>
                                        <span className="k-type__about">{type.description}</span>
                                    </span>
                                </AppLink>
                            ))}
                        </section>
                    ),
                )}
            </Stack>
        </Dialog>
    );
}
