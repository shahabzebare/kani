import { useModuleT, type SharedKey, type Translate } from '@/i18n';

import type en from '../../../lang/en.json';

type ModuleWords = typeof en;

export type SisWords = Translate<SharedKey | keyof ModuleWords>;

/** The words of this module and the shared ones. */
export function useSisT(): SisWords {
    return useModuleT<ModuleWords>();
}

type FieldWord = Extract<keyof ModuleWords, `sis.field.${string}`>;
type ValueWord = Extract<keyof ModuleWords, `sis.value.${string}`>;

/** The server's column names, in words. */
const fields: Readonly<Record<string, FieldWord>> = {
    name: 'sis.field.name',
    given_name: 'sis.field.name',
    father_name: 'sis.field.name',
    grandfather_name: 'sis.field.name',
    family_name: 'sis.field.name',
    given_name_latin: 'sis.field.latin_name',
    father_name_latin: 'sis.field.latin_name',
    grandfather_name_latin: 'sis.field.latin_name',
    family_name_latin: 'sis.field.latin_name',
    student_number: 'sis.field.student_number',
    staff_number: 'sis.field.staff_number',
    username: 'sis.field.username',
    email: 'sis.field.email',
    phone: 'sis.field.phone',
    home_org_unit_id: 'sis.field.unit',
    org_unit_id: 'sis.field.unit',
    title: 'sis.field.title',
    alt_title: 'sis.field.title',
    dates: 'sis.field.dates',
    starts_on: 'sis.field.dates',
    ends_on: 'sis.field.dates',
    term_id: 'sis.field.term',
    role: 'sis.field.role',
    status: 'sis.field.status',
    enrolment: 'sis.field.enrolment',
};

const values: Readonly<Record<string, ValueWord>> = {
    active: 'sis.value.active',
    pending: 'sis.value.pending',
    suspended: 'sis.value.suspended',
    archived: 'sis.value.archived',
    removed: 'sis.value.removed',
    teacher: 'sis.value.teacher',
    assistant: 'sis.value.assistant',
    student: 'sis.value.student',
    viewer: 'sis.value.viewer',
};

export function fieldName(t: SisWords, column: string): string {
    const word = fields[column];

    return word === undefined ? column : t(word);
}

/** A role or a state in words. Any other value stays as it is. */
export function valueText(t: SisWords, column: string, value: string): string {
    const word = column === 'role' || column === 'status' ? values[value] : undefined;

    return word === undefined ? value : t(word);
}
