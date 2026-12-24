import type { GradeMethod, QuizItem, QuizPreset, ReviewPreset } from './types';

/** What the server sends for a quiz that is being changed. */
export interface QuizValues {
    readonly preset: QuizPreset;
    readonly opensAt: string | null;
    readonly closesAt: string | null;
    readonly timeLimit: number | null;
    readonly attempts: number | null;
    readonly gradeMethod: GradeMethod;
    readonly maxPoints: string;
    readonly passPoints: string | null;
    readonly categoryId: number | null;
    readonly perPage: number;
    readonly navigation: 'free' | 'sequential';
    readonly shuffleQuestions: boolean;
    readonly shuffleChoices: boolean;
    readonly password: string | null;
    readonly networks: readonly string[];
    readonly review: ReviewPreset;
    readonly anonymous: boolean;
}

/** The same as the fields of a form hold it: texts, and "" for nothing. */
export interface QuizDraft {
    readonly title: string;
    readonly description: string;
    readonly isVisible: boolean;
    readonly preset: QuizPreset;
    readonly opensAt: string;
    readonly closesAt: string;
    readonly timeLimit: string;
    readonly attempts: string;
    readonly gradeMethod: GradeMethod;
    readonly maxPoints: string;
    readonly passPoints: string;
    readonly categoryId: string;
    readonly perPage: string;
    readonly navigation: 'free' | 'sequential';
    readonly shuffleQuestions: boolean;
    readonly shuffleChoices: boolean;
    readonly password: string;
    readonly networks: string;
    readonly review: ReviewPreset;
    readonly anonymous: boolean;
}

/** What each kind of quiz starts from. Everything can still be changed. */
export const presets = {
    practice: { timeLimit: '', attempts: '', gradeMethod: 'highest', perPage: '1', navigation: 'free', shuffleQuestions: false, shuffleChoices: true, review: 'practice' },
    midterm: { timeLimit: '60', attempts: '1', gradeMethod: 'highest', perPage: '1', navigation: 'free', shuffleQuestions: true, shuffleChoices: true, review: 'exam' },
    final: { timeLimit: '120', attempts: '1', gradeMethod: 'highest', perPage: '1', navigation: 'free', shuffleQuestions: true, shuffleChoices: true, review: 'marks_after_close' },
} as const satisfies Record<Exclude<QuizPreset, 'custom'>, Partial<QuizDraft>>;

function text(value: number | string | null | undefined): string {
    return String(value ?? '');
}

export function startDraft(item: QuizItem | null, quiz: QuizValues | null): QuizDraft {
    return {
        title: item?.title ?? '',
        description: item?.description ?? '',
        isVisible: item?.isVisible ?? true,
        preset: quiz?.preset ?? 'midterm',
        ...presets.midterm,
        ...(quiz === null
            ? {}
            : {
                  gradeMethod: quiz.gradeMethod,
                  navigation: quiz.navigation,
                  shuffleQuestions: quiz.shuffleQuestions,
                  shuffleChoices: quiz.shuffleChoices,
                  review: quiz.review,
                  timeLimit: text(quiz.timeLimit),
                  attempts: text(quiz.attempts),
                  perPage: text(quiz.perPage),
              }),
        opensAt: quiz?.opensAt ?? '',
        closesAt: quiz?.closesAt ?? '',
        maxPoints: quiz?.maxPoints ?? '100',
        passPoints: quiz?.passPoints ?? '',
        categoryId: text(quiz?.categoryId),
        password: quiz?.password ?? '',
        networks: quiz?.networks.join('\n') ?? '',
        anonymous: quiz?.anonymous ?? true,
    };
}

function orNull(value: string): string | null {
    return value.trim() === '' ? null : value.trim();
}

/** What the server expects. */
export function toForm({ title, description, isVisible, ...draft }: QuizDraft, showDescription: boolean): object {
    return {
        ...draft,
        details: { title, description, isVisible, showDescription },
        opensAt: orNull(draft.opensAt),
        closesAt: orNull(draft.closesAt),
        timeLimit: orNull(draft.timeLimit),
        attempts: orNull(draft.attempts),
        passPoints: orNull(draft.passPoints),
        categoryId: orNull(draft.categoryId),
        password: orNull(draft.password),
        networks: draft.networks.split(/[\s,]+/).filter((network) => network !== ''),
    };
}
