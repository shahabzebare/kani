import type { Answer, AnswerKey, AnswerResult, CourseHeader, QuestionKind, StudentQuestion } from '@/ui';

/* What the server sends. Each type matches the Data class named beside it. */

export type AttemptState = 'in_progress' | 'submitted' | 'needs_grading' | 'graded';
export type SubmittedBy = 'student' | 'timer' | 'deadline' | 'teacher';
export type ReviewPreset = 'exam' | 'practice' | 'marks_after_close' | 'nothing';
export type GradeMethod = 'highest' | 'average' | 'first' | 'last';
export type QuizPreset = 'practice' | 'midterm' | 'final' | 'custom';

/** ContentItemData */
export interface QuizItem {
    readonly id: number;
    readonly title: string;
    readonly description: string | null;
    readonly showDescription: boolean;
    readonly isVisible: boolean;
}

/** QuizFactsData */
export interface QuizFacts {
    readonly opensAt: string | null;
    readonly closesAt: string | null;
    readonly timeLimit: number | null;
    /** The times are those of a student with an extension. */
    readonly isExtended: boolean;
    readonly attemptsAllowed: number | null;
    readonly gradeMethod: GradeMethod;
    readonly navigation: 'free' | 'sequential';
    readonly review: ReviewPreset;
    readonly questions: number;
    readonly maxPoints: number | null;
    readonly passPoints: number | null;
    readonly hasPassword: boolean;
    readonly hasNetworks: boolean;
}

/** AttemptRowData */
export interface AttemptRow {
    readonly id: number;
    readonly number: number;
    readonly state: AttemptState;
    readonly startedAt: string;
    readonly submittedAt: string | null;
    readonly submittedBy: SubmittedBy | null;
    readonly receipt: string | null;
    readonly points: number | null;
    readonly isCounted: boolean;
    readonly canReview: boolean;
}

/** ReviewQuestionData */
export interface ReviewQuestion {
    readonly position: number;
    readonly question: StudentQuestion;
    readonly answer: Answer | null;
    readonly isFlagged: boolean;
    readonly maxMark: number | null;
    readonly mark: number | null;
    readonly result: AnswerResult | null;
    readonly feedback: readonly string[];
    readonly generalFeedback: string | null;
    readonly comment: string | null;
    readonly key: AnswerKey | null;
    readonly revision: number | null;
    readonly isManual: boolean;
    readonly correction: Exclude<Correction, 'original'> | null;
}

export type Correction = 'version' | 'either' | 'full_marks' | 'not_counted' | 'original';

/** RegradeRowData */
export interface Regrade {
    readonly id: number;
    readonly status: 'checking' | 'ready' | 'applying' | 'applied' | 'cancelled' | 'failed';
    readonly reason: string;
    readonly changes: readonly { readonly questionId: number; readonly correction: Correction; readonly name: string; readonly number: number | null }[];
    /** RegradeSummaryData */
    readonly summary: Readonly<Record<'students' | 'up' | 'down' | 'other' | 'nowPass' | 'nowFail' | 'seen' | 'seenDown' | 'kept' | 'byHand' | 'running', number>> | null;
    /** Goes up each time the numbers are worked out. */
    readonly checks: number;
    readonly wasOutdated: boolean;
    readonly author: string | null;
    readonly createdAt: string;
    readonly appliedAt: string | null;
}

/** PageLinksData */
export interface Pages {
    readonly page: number;
    readonly perPage: number;
    readonly total: number;
}

/** What every page about one quiz gets. */
export interface QuizPageProps {
    readonly course: CourseHeader;
    readonly item: QuizItem;
}

/** SlotRowData */
export interface SlotRow {
    readonly id: number;
    readonly questionId: number | null;
    readonly categoryId: number | null;
    readonly withSubcategories: boolean;
    readonly name: string;
    readonly kind: QuestionKind | null;
    readonly isReady: boolean;
    readonly maxMark: number;
}

/** BankCategoryData */
export interface BankCategory {
    readonly id: number;
    readonly parentId: number | null;
    readonly name: string;
    readonly depth: number;
    readonly questions: number;
    readonly ready: number;
}
