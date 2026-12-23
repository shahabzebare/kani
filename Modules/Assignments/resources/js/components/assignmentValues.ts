import type { AssignmentValues } from './types';

/** What the fields hold. Numbers stay as typed until the form is sent. */
export interface AssignmentDraft {
    readonly title: string;
    readonly instructions: string;
    readonly isVisible: boolean;
    readonly alwaysShowInstructions: boolean;
    readonly opensAt: string;
    readonly dueAt: string;
    readonly cutoffAt: string;
    readonly acceptsFiles: boolean;
    readonly acceptsText: boolean;
    readonly maxFiles: string;
    readonly maxFileMegabytes: string;
    readonly allowedExtensions: string;
    readonly wordLimit: string;
    readonly requireSubmit: boolean;
    readonly requireStatement: boolean;
    readonly hasPoints: boolean;
    readonly maxPoints: string;
    readonly passPoints: string;
    readonly categoryId: string;
    readonly gradeReleaseMode: AssignmentValues['gradeReleaseMode'];
    readonly notifyStudents: boolean;
    readonly notifyGraders: AssignmentValues['notifyGraders'];
    readonly latePenalties: boolean;
    readonly recalculate: boolean | null;
}

const text = (value: number | string | null): string => (value === null ? '' : String(value));
const number = (value: string): number | null => (value.trim() === '' ? null : Number(value));
const moment = (value: string): string | null => (value === '' ? null : value);

export function startDraft(values: AssignmentValues): AssignmentDraft {
    return {
        title: values.title,
        instructions: values.instructions ?? '',
        isVisible: values.isVisible,
        alwaysShowInstructions: values.alwaysShowInstructions,
        opensAt: text(values.opensAt),
        dueAt: text(values.dueAt),
        cutoffAt: text(values.cutoffAt),
        acceptsFiles: values.acceptsFiles,
        acceptsText: values.acceptsText,
        maxFiles: text(values.maxFiles),
        maxFileMegabytes: text(values.maxFileMegabytes),
        allowedExtensions: values.allowedExtensions.join(', '),
        wordLimit: text(values.wordLimit),
        requireSubmit: values.requireSubmit,
        requireStatement: values.requireStatement,
        hasPoints: values.maxPoints !== null,
        maxPoints: text(values.maxPoints ?? 100),
        passPoints: text(values.passPoints),
        categoryId: text(values.categoryId),
        gradeReleaseMode: values.gradeReleaseMode,
        notifyStudents: values.notifyStudents,
        notifyGraders: values.notifyGraders,
        latePenalties: values.latePenalties,
        recalculate: values.recalculate,
    };
}

/** ".PDF, docx zip" becomes ["pdf", "docx", "zip"]. */
export function readExtensions(typed: string): readonly string[] {
    const found = typed
        .toLowerCase()
        .split(/[\s,،;]+/)
        .map((extension) => extension.replace(/^\*?\./, ''))
        .filter((extension) => extension !== '');

    return [...new Set(found)];
}

/** AssignmentFormData, as the server reads it. */
export function toValues(draft: AssignmentDraft, fileIds: readonly string[]): Omit<AssignmentValues, 'maxFiles' | 'maxFileMegabytes'> & { readonly maxFiles: number | null; readonly maxFileMegabytes: number | null } {
    const { hasPoints, ...rest } = draft;

    return {
        ...rest,
        fileIds,
        opensAt: moment(draft.opensAt),
        dueAt: moment(draft.dueAt),
        cutoffAt: moment(draft.cutoffAt),
        maxFiles: number(draft.maxFiles),
        maxFileMegabytes: number(draft.maxFileMegabytes),
        allowedExtensions: readExtensions(draft.allowedExtensions),
        wordLimit: number(draft.wordLimit),
        maxPoints: hasPoints ? number(draft.maxPoints) : null,
        passPoints: hasPoints ? number(draft.passPoints) : null,
        categoryId: hasPoints ? number(draft.categoryId) : null,
        latePenalties: hasPoints && draft.latePenalties,
    };
}
