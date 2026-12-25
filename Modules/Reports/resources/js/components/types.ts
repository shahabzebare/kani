import type { CourseHeader } from '@/ui';

export type ReportKind = 'missing' | 'grades' | 'inactive';

/** ReportLinkData on the server. */
export interface ReportLink {
    readonly kind: ReportKind;
    readonly url: string;
}

/** PersonData. The number and the address are null for readers who may not have them. */
export interface Person {
    readonly id: number;
    readonly name: string;
    readonly studentNumber: string | null;
    readonly url: string | null;
}

export interface Pages {
    readonly page: number;
    readonly perPage: number;
    readonly total: number;
}

/** What every report about one course gets. */
export interface CourseReportProps {
    readonly course: CourseHeader;
    readonly reports: readonly ReportLink[];
    readonly canExport: boolean;
}

export interface Unit {
    readonly id: number;
    readonly name: string;
    readonly depth: number;
}

export interface Term {
    readonly id: number;
    readonly name: string;
}

/** What every report over many courses gets. */
export interface UnitReportProps {
    readonly reports: readonly ReportLink[];
    /** The units that the reader looks after. */
    readonly units: readonly Unit[];
    /** Null for all of them. */
    readonly unit: number | null;
}

export type TotalKind = 'so_far' | 'final';

export const totalKinds = ['so_far', 'final'] as const satisfies readonly TotalKind[];

/** QuietDays */
export const quietDays = [7, 14, 30, 60] as const;
export const usualQuietDays = 14;
