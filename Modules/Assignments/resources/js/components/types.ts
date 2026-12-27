import type { UploadedFile } from '@/ui';

/* What the server sends. Each type matches the Data class or enum named beside it. */

/** LateStepData */
export interface LateStep {
    /** Null for everything later than the other steps. */
    readonly upToMinutes: number | null;
    /** A part of the assignment's maximum, 0 to 100. */
    readonly percent: number;
}

export type LateRulesScope = 'university' | 'unit' | 'course' | 'assignment';

/** LateRulesData */
export interface LateRules {
    readonly scope: LateRulesScope;
    readonly unit: string | null;
    readonly steps: readonly LateStep[];
}

/** AssignmentData */
export interface Assignment {
    readonly id: number;
    readonly title: string;
    readonly isVisible: boolean;
    readonly opensAt: string | null;
    readonly dueAt: string | null;
    readonly cutoffAt: string | null;
    /** The dates are those of one student with an extension. */
    readonly isExtended: boolean;
    readonly acceptsFiles: boolean;
    readonly acceptsText: boolean;
    readonly maxFiles: number;
    readonly maxFileBytes: number;
    readonly allowedExtensions: readonly string[];
    readonly wordLimit: number | null;
    readonly requireSubmit: boolean;
    readonly requireStatement: boolean;
    /** Null when there is feedback and no grade. */
    readonly maxPoints: number | null;
    readonly gradesAreFinal: boolean;
    /** Null when late work loses nothing. */
    readonly lateRules: LateRules | null;
}

/** SubmissionData */
export interface Submission {
    readonly status: 'new' | 'draft' | 'submitted' | 'reopened';
    readonly version: number;
    readonly text: string | null;
    readonly wordCount: number | null;
    readonly files: readonly UploadedFile[];
    readonly submittedAt: string | null;
    readonly lateBySeconds: number;
    readonly receiptCode: string | null;
    readonly savedAt: string;
}

/** GradeData */
export interface Grade {
    readonly version: number;
    readonly points: number | null;
    readonly penaltyPercent: number;
    readonly penaltyPoints: number;
    readonly lateBySeconds: number;
    readonly finalPoints: number | null;
    readonly feedback: string | null;
    readonly files: readonly UploadedFile[];
    readonly gradedBy: string | null;
    readonly gradedAt: string | null;
    readonly releasedAt: string | null;
}

/** GradingStatus */
export type GradingStatus = 'needs_grading' | 'graded' | 'draft' | 'not_submitted';

/** QueueFilter */
export type QueueFilter = 'all' | 'needs_grading' | 'late' | 'graded' | 'not_released' | 'not_submitted';

/** QueueSort */
export type QueueSort = 'name' | 'submitted';

/** QueueCountsData */
export interface QueueCounts {
    readonly all: number;
    readonly needsGrading: number;
    readonly late: number;
    readonly graded: number;
    readonly notReleased: number;
    readonly notSubmitted: number;
}

/** QueueRowData */
export interface QueueRow {
    readonly studentId: number;
    readonly name: string;
    readonly initials: string;
    readonly studentNumber: string | null;
    readonly status: GradingStatus;
    readonly submittedAt: string | null;
    readonly lateBySeconds: number;
    /** Their own due date, when it is later than that of the class. */
    readonly extendedUntil: string | null;
    readonly isResubmitted: boolean;
    readonly fileCount: number;
    readonly points: number | null;
    readonly finalPoints: number | null;
    readonly gradeVersion: number;
    readonly isReleased: boolean;
    readonly isLocked: boolean;
    readonly url: string;
}

/** PageLinksData */
export interface Pages {
    readonly page: number;
    readonly perPage: number;
    readonly total: number;
}

/** AssignmentFormData */
export interface AssignmentValues {
    readonly title: string;
    readonly instructions: string | null;
    readonly fileIds: readonly string[];
    readonly isVisible: boolean;
    readonly alwaysShowInstructions: boolean;
    /** "2027-01-03T23:59", at the university's clock. */
    readonly opensAt: string | null;
    readonly dueAt: string | null;
    readonly cutoffAt: string | null;
    readonly acceptsFiles: boolean;
    readonly acceptsText: boolean;
    readonly maxFiles: number;
    readonly maxFileMegabytes: number;
    readonly allowedExtensions: readonly string[];
    readonly wordLimit: number | null;
    readonly requireSubmit: boolean;
    readonly requireStatement: boolean;
    readonly maxPoints: number | null;
    readonly passPoints: number | null;
    readonly categoryId: number | null;
    readonly gradeReleaseMode: 'immediate' | 'manual';
    readonly notifyStudents: boolean;
    readonly notifyGraders: 'none' | 'late' | 'all';
    readonly latePenalties: boolean;
    readonly recalculate: boolean | null;
}
