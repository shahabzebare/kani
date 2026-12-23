import type { Answer, StudentQuestion } from '@/ui';

/** PaperQuestionData on the server. */
export interface PaperQuestion {
    readonly position: number;
    readonly page: number;
    readonly maxMark: number;
    readonly question: StudentQuestion;
}

/** AttemptPageData on the server. */
export interface AttemptPage {
    readonly id: number;
    /** Allows this page, and no other, to save. */
    readonly token: string;
    /** The number of the newest save. */
    readonly seq: number;
    readonly now: number;
    /** 0 without one. */
    readonly deadline: number;
    readonly page: number;
    readonly isSequential: boolean;
    readonly isPreview: boolean;
    readonly questions: readonly PaperQuestion[];
    readonly places: readonly { readonly position: number; readonly page: number }[];
    /** By position. PHP sends an empty map as a list. */
    readonly answers: Readonly<Record<number, { readonly seq: number; readonly value: Answer | null }>>;
    readonly flags: readonly number[];
}

/** SaveData on the server. */
export interface SaveRequest {
    readonly seq: number;
    readonly base: number;
    readonly full: boolean;
    readonly page: number;
    readonly answers: Readonly<Record<number, Answer | null>>;
    readonly flags: Readonly<Record<number, boolean>>;
    readonly wantsQuestions?: true;
    readonly isTimer?: true;
}

/** SaveReplyData on the server. */
export interface SaveReply {
    readonly status: 'ok' | 'duplicate' | 'resync' | 'late' | 'closed' | 'stale' | 'slow' | 'network';
    readonly seq: number;
    readonly now: number;
    readonly deadline: number;
    readonly page: number;
    /** Positions whose answer the server can't use. */
    readonly refused: readonly number[];
    readonly questions: readonly PaperQuestion[];
}

/** Null when there was no answer, or not one of ours. */
export type Reply = SaveReply | { readonly status: 'submitted' } | null;

/** Sends one request. "isLast" means the page may be gone before the answer comes. */
export type Send = (action: 'save' | 'submit', request: SaveRequest, isLast: boolean) => Promise<Reply>;
