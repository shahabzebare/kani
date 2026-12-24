import type { AnswerKey, BadgeTone, QuestionKind, StudentQuestion } from '@/ui';

import type en from '../../../lang/en.json';

/* What the server sends about an import. Each type matches the Data class named beside it. */

type Codes<Prefix extends string> = keyof typeof en extends infer Key ? (Key extends `questions.import.${Prefix}.${infer Code}` ? Code : never) : never;

export type ImportStatus = Codes<'step'>;

export type ItemStatus = Exclude<Codes<'status'>, 'all'>;

/** ImportData */
export interface ImportSummary {
    readonly id: number;
    readonly fileName: string;
    readonly status: ImportStatus;
    /** The start of the file in each likely encoding, when a teacher has to choose. */
    readonly samples: readonly { readonly encoding: Codes<'encoding'>; readonly lines: readonly string[] }[];
    readonly counts: Readonly<Partial<Record<ItemStatus | 'undone' | 'kept', number>>>;
    readonly failure: Codes<'failure'> | null;
    readonly failureDetail: string | null;
    readonly createdAt: string;
    readonly expiresAt: string;
}

/** ImportItemData */
export interface ImportItem {
    readonly id: number;
    readonly position: number;
    readonly line: number;
    readonly sourceType: string;
    readonly kind: QuestionKind | null;
    readonly name: string;
    readonly category: string | null;
    readonly status: ItemStatus;
    readonly isWanted: boolean;
    readonly notes: readonly { readonly code: Codes<'note'>; readonly params: Readonly<Record<string, string>> }[];
    readonly question: StudentQuestion | null;
    readonly answerKey: AnswerKey | null;
    readonly duplicateOf: number | null;
    readonly questionId: number | null;
}

/** ImportCategoryData */
export interface FileCategory {
    readonly id: number;
    readonly name: string;
    readonly depth: number;
    readonly questions: number;
    readonly categoryId: number | null;
}

/** Those a teacher can choose to import. */
export const openStatuses: readonly ItemStatus[] = ['ok', 'warning', 'duplicate'];

export const itemStatuses = ['ok', 'warning', 'duplicate', 'error', 'unsupported', 'imported', 'skipped'] as const satisfies readonly ItemStatus[];

export const itemTones = {
    ok: 'success',
    warning: 'warning',
    error: 'danger',
    unsupported: 'danger',
    duplicate: 'neutral',
    imported: 'success',
    skipped: 'neutral',
} as const satisfies Record<ItemStatus, BadgeTone>;

export const stepTones = {
    parsing: 'info',
    awaiting_encoding: 'warning',
    preview_ready: 'info',
    committing: 'info',
    completed: 'success',
    failed: 'danger',
    undone: 'neutral',
} as const satisfies Record<ImportStatus, BadgeTone>;

interface Chosen {
    readonly items: readonly ImportItem[];
    /** How many questions of the whole file come in. */
    readonly wanted: number;
}

export function withChoice({ items, wanted }: Chosen, id: number, isWanted: boolean): Chosen {
    return { items: items.map((item) => (item.id === id ? { ...item, isWanted } : item)), wanted: wanted + (isWanted ? 1 : -1) };
}

const knownTypes = {
    match: true,
    matching: true,
    cloze: true,
    multianswer: true,
    calculated: true,
    calculatedsimple: true,
    calculatedmulti: true,
    ddwtos: true,
    ddimageortext: true,
    ddmarker: true,
    gapselect: true,
    ordering: true,
    randomsamatch: true,
    random: true,
    description: true,
} as const satisfies Record<Codes<'type'>, true>;

/** Whether this type of Moodle has a name in our languages. Plugins bring types of their own. */
export function isKnownType(type: string): type is Codes<'type'> {
    return Object.hasOwn(knownTypes, type);
}
