import type { CourseHeader, GroupPicker } from '@/ui';

/* What the server sends. Each type matches the Data class named beside it. Numbers come as text, so no digit is lost. */

export type CellFlag = 'override' | 'activity_changed' | 'excluded' | 'absent' | 'withheld' | 'dropped' | 'below_pass' | 'provisional' | 'feedback';

export type ReleaseState = 'hidden' | 'scheduled' | 'released';

export type Aggregation = 'weighted' | 'points';

/** CellData */
export interface Cell {
    readonly points: string | null;
    readonly version: number;
    readonly flags: readonly CellFlag[];
}

/** ItemFactsData */
export interface ItemFacts {
    readonly maxPoints: string;
    readonly passPoints: string | null;
    readonly code: string | null;
    /** Made by hand. The marks of other columns come from an activity. */
    readonly isManual: boolean;
    readonly isExtraCredit: boolean;
    readonly countsTowardsTotal: boolean;
    readonly isLocked: boolean;
    /** At the university's clock, as a date and time field shows it. */
    readonly lockAt: string | null;
}

/** CategoryFactsData */
export interface CategoryFacts {
    readonly aggregation: Aggregation;
    readonly dropLowest: number;
    /** False while the columns inside are too different to leave one out. */
    readonly dropsLowest: boolean;
    /** Of the weights or points inside. */
    readonly sum: string;
}

interface PartFacts {
    readonly id: number;
    readonly parentId: number | null;
    /** The course total is 0. */
    readonly depth: number;
    readonly title: string;
    readonly weight: string | null;
    /** How much of the course it is, in percent. */
    readonly share: string;
    readonly releaseState: ReleaseState;
    readonly releaseAt: string | null;
    readonly isShown: boolean;
}

export type ItemPart = PartFacts & { readonly type: 'item'; readonly item: ItemFacts; readonly category: null };
export type CategoryPart = PartFacts & { readonly type: 'category'; readonly item: null; readonly category: CategoryFacts };

/** PartData: a category or a column, in the order of the gradebook. The first one is the course total. */
export type Part = ItemPart | CategoryPart;

/** GradebookData */
export interface Gradebook {
    readonly maxPoints: string;
    readonly passPercent: string | null;
    readonly displayDecimals: number;
    readonly allowOverMax: boolean;
    readonly isUpdating: boolean;
    readonly hasFailed: boolean;
    readonly updatedAt: string | null;
    readonly parts: readonly Part[];
}

/** GradebookRowData */
export interface GradebookRow {
    readonly id: number;
    readonly name: string;
    readonly initials: string;
    readonly studentNumber: string | null;
    /** Keyed by column. A student without a mark has no cell. */
    readonly cells: Readonly<Record<string, Cell | undefined>>;
    readonly categories: Readonly<Record<string, string | null | undefined>>;
    readonly running: string | null;
    readonly official: string | null;
    readonly letter: string | null;
    readonly isPass: boolean | null;
}

/** HistoryChangeData */
export interface HistoryChange {
    readonly field: string;
    readonly old: string | boolean | null;
    readonly new: string | boolean | null;
}

/** HistoryLineData */
export interface HistoryLine {
    readonly id: number;
    readonly at: string;
    readonly type: string;
    readonly student: string | null;
    /** Empty for something that is deleted for good. */
    readonly part: string | null;
    readonly actor: string | null;
    readonly source: string;
    readonly reason: string | null;
    readonly changes: readonly HistoryChange[];
}

/** EntryDetailsData */
export interface EntryDetails {
    readonly cell: Cell;
    readonly isManual: boolean;
    readonly isLocked: boolean;
    readonly activityPoints: string | null;
    readonly overrideReason: string | null;
    readonly overriddenBy: string | null;
    readonly overriddenAt: string | null;
    readonly excludedReason: string | null;
    readonly isReasonVisible: boolean;
    readonly withheldReason: string | null;
    readonly feedback: string | null;
    readonly history: readonly HistoryLine[];
}

/** ReportItemData */
export interface ReportItem {
    readonly id: number;
    readonly title: string;
    readonly maxPoints: string;
    readonly points: string | null;
    readonly flags: readonly CellFlag[];
    readonly isExtraCredit: boolean;
    readonly countsTowardsTotal: boolean;
    readonly contribution: string | null;
    readonly feedback: string | null;
    readonly reason: string | null;
    readonly releasedAt: string | null;
    readonly isShown: boolean;
}

/** ReportSectionData */
export interface ReportSection {
    readonly id: number;
    /** Null for the columns that are in no category. */
    readonly title: string | null;
    readonly depth: number;
    readonly share: string | null;
    readonly percent: string | null;
    readonly items: readonly ReportItem[];
}

/** ReportData */
export interface Report {
    readonly maxPoints: string;
    readonly displayDecimals: number;
    readonly isUpdating: boolean;
    readonly running: string | null;
    /** When work without a mark counts as 0. Null while the student can't see every mark. */
    readonly final: string | null;
    readonly official: string | null;
    readonly letter: string | null;
    readonly isPass: boolean | null;
    readonly counted: number;
    readonly total: number;
    readonly sections: readonly ReportSection[];
}

/** PageLinksData */
export interface Pages {
    readonly page: number;
    readonly perPage: number;
    readonly total: number;
}

export interface Averages {
    readonly items: Readonly<Record<string, string | undefined>>;
    readonly categories: Readonly<Record<string, string | undefined>>;
}

/** What the pages with marks to type have in common. */
export interface MarksPageProps {
    readonly course: CourseHeader;
    readonly gradebook: Gradebook;
    readonly rows: readonly GradebookRow[];
    readonly pages: Pages;
    readonly filter: { readonly search: string | null; readonly group: number | null };
    readonly groups: GroupPicker;
    readonly canEdit: boolean;
}

export function isItem(part: Part): part is ItemPart {
    return part.type === 'item';
}

export function isCategory(part: Part): part is CategoryPart {
    return part.type === 'category';
}
