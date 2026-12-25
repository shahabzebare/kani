export interface AgendaRow {
    readonly key: string;
    readonly courseCode: string;
    readonly title: string;
    readonly url: string;
    readonly at: string;
    readonly moment: 'due' | 'opens' | 'closes';
    readonly lateUntil: string | null;
    /** The time is the reader's own, because of an extension. */
    readonly isExtended: boolean;
    /** Null when the reader teaches the course. */
    readonly status: 'open' | 'in_progress' | 'overdue' | 'submitted' | 'graded' | 'missed' | null;
    readonly submitted: number | null;
    readonly students: number | null;
    readonly isVisible: boolean;
}

export interface HomeCourse {
    readonly id: number;
    readonly code: string;
    readonly title: string;
    readonly url: string;
    readonly teachers: readonly string[];
    readonly isVisible: boolean;
    readonly next: AgendaRow | null;
}

export interface WaitingWork {
    readonly key: string;
    readonly courseCode: string;
    readonly title: string;
    readonly url: string;
    readonly count: number;
    readonly since: string;
}

export interface News {
    readonly id: number;
    readonly title: string;
    readonly excerpt: string;
    readonly place: string | null;
    readonly isUrgent: boolean;
    readonly isRead: boolean;
    readonly publishedAt: string | null;
    readonly url: string;
}

export interface AttentionInfo {
    readonly key: string;
    readonly tone: 'info' | 'warning' | 'danger';
    readonly title: string;
    readonly text: string;
    readonly url: string;
    readonly action: string;
}
