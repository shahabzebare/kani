import type { ReactNode } from 'react';

import { useT } from '@/i18n';

import { Select } from './Field';

/** GroupPickerData on the server. */
export interface GroupPicker {
    /** CourseGroupData: the groups the reader may choose, their own first. */
    readonly groups: readonly { readonly id: number; readonly name: string; readonly isOwn: boolean }[];
    /** Null for everyone, 0 for people without a group. */
    readonly selected: number | null;
    readonly offersNoGroup: boolean;
}

interface GroupSelectProps {
    readonly picker: GroupPicker;
    readonly onChange: (group: number | null) => void;
}

/** Limits a list of people to one group of the course. Shows nothing in a course without groups. */
export function GroupSelect({ picker, onChange }: GroupSelectProps): ReactNode {
    const t = useT();

    if (picker.groups.length === 0) {
        return null;
    }

    return (
        <Select
            label={t('ui.group')}
            value={picker.selected === null ? '' : String(picker.selected)}
            options={[
                { value: '', label: t('ui.group_everyone') },
                ...picker.groups.map(({ id, name, isOwn }) => ({ value: String(id), label: isOwn ? t('ui.group_own', { name }) : name })),
                ...(picker.offersNoGroup ? [{ value: '0', label: t('ui.group_none') }] : []),
            ]}
            onChange={(event) => {
                onChange(event.target.value === '' ? null : Number(event.target.value));
            }}
        />
    );
}
