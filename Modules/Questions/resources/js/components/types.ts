import type { BadgeTone, QuestionKind } from '@/ui';

/* What the server sends. Each type matches the Data class named beside it. */

export type VersionStatus = 'draft' | 'ready' | 'hidden';

export const questionKinds = ['single_choice', 'multi_choice', 'true_false', 'short_answer', 'numerical', 'essay'] as const satisfies readonly QuestionKind[];

/** BankCategoryData */
export interface BankCategory {
    readonly id: number;
    readonly parentId: number | null;
    readonly name: string;
    /** 1 for a category at the top. */
    readonly depth: number;
    readonly questions: number;
    readonly ready: number;
}

/** QuestionRowData */
export interface QuestionRow {
    readonly id: number;
    readonly categoryId: number;
    readonly kind: QuestionKind;
    readonly name: string;
    readonly status: VersionStatus;
    readonly source: 'manual' | 'import' | 'ai_draft' | 'copy';
    readonly version: number;
    readonly mark: number;
    readonly tags: readonly string[];
    readonly uses: number;
    readonly isUsable: boolean;
    readonly updatedAt: string;
}

/** QuestionUseData */
export interface QuestionUse {
    readonly title: string;
    readonly url: string;
    readonly attempts: number;
}

export function categoryOptions(categories: readonly BankCategory[]): readonly { readonly value: string; readonly label: string }[] {
    return categories.map(({ id, name, depth }) => ({ value: String(id), label: '\u00A0\u00A0\u00A0'.repeat(depth - 1) + name }));
}

export const statusTones = { draft: 'warning', ready: 'success', hidden: 'neutral' } as const satisfies Record<VersionStatus, BadgeTone>;
