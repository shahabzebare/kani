import type { BadgeTone } from '@/ui';

import type en from '../../../lang/en.json';

type CodeOf<Prefix extends string> = Extract<keyof typeof en, `${Prefix}${string}`> extends `${Prefix}${infer Code}` ? Code : never;

export type UploadStep = CodeOf<'sis.upload.status.'>;
export type UploadFieldName = CodeOf<'sis.upload.field.'>;
export type RowStatus = CodeOf<'sis.upload.row.'>;

/** UploadData on the server. */
export interface UploadSummary {
    readonly id: number;
    readonly fileName: string;
    readonly uploadedBy: string | null;
    readonly status: UploadStep;
    readonly samples: readonly { readonly encoding: CodeOf<'sis.upload.encoding.'>; readonly lines: readonly string[] }[];
    readonly failure: CodeOf<'sis.upload.failure.'> | null;
    readonly failureDetail: string | null;
    readonly createdAt: string;
    readonly expiresAt: string;
}

/** UploadColumnData on the server. */
export interface UploadColumn {
    readonly title: string;
    readonly field: UploadFieldName | null;
    readonly samples: readonly string[];
    readonly isSecret: boolean;
}

export interface UploadNote {
    readonly code: CodeOf<'sis.upload.note.'>;
    readonly params: Readonly<Record<string, string>>;
}

/** UploadRowData on the server. */
export interface UploadRow {
    readonly row: number;
    readonly status: RowStatus | null;
    readonly name: string;
    readonly number: string;
    readonly unit: string | null;
    readonly changes: readonly { readonly field: string; readonly before: string | null; readonly after: string }[];
    readonly notes: readonly UploadNote[];
    readonly url: string | null;
}

export interface UploadOptions {
    readonly unitId: number | null;
    readonly studentDigits: number | null;
    readonly staffDigits: number | null;
}

/** OrgUnitSummaryData on the server. */
export interface UnitOption {
    readonly id: number;
    readonly name: string;
    readonly depth: number;
}

export const uploadFields: readonly UploadFieldName[] = [
    'student_number',
    'staff_number',
    'username',
    'full_name',
    'given_name',
    'father_name',
    'grandfather_name',
    'family_name',
    'full_name_latin',
    'given_name_latin',
    'father_name_latin',
    'grandfather_name_latin',
    'family_name_latin',
    'email',
    'phone',
    'unit',
];

export const rowStatuses: readonly RowStatus[] = ['error', 'create', 'update', 'created', 'updated', 'unchanged', 'left_out'];

export const stepTones: Readonly<Record<UploadStep, BadgeTone>> = {
    awaiting_encoding: 'warning',
    awaiting_columns: 'warning',
    reading: 'info',
    ready: 'warning',
    saving: 'info',
    done: 'success',
    failed: 'danger',
};

export const rowTones: Readonly<Record<RowStatus, BadgeTone>> = {
    error: 'danger',
    create: 'info',
    update: 'info',
    created: 'success',
    updated: 'success',
    unchanged: 'neutral',
    left_out: 'neutral',
};
