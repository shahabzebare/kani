import type { QuestionKind } from '@/ui';

/* What a question holds besides its text. Each type matches the ContentData class of the same name on the server. */

export interface Choice {
    /** Empty for a choice the server hasn't seen yet. */
    readonly id: string;
    readonly text: string;
    /** From -1 to 1. */
    readonly fraction: number;
    readonly feedback: string | null;
}

export interface ChoiceContent {
    readonly choices: readonly Choice[];
    readonly shuffle: boolean;
    readonly scoring: 'partial' | 'all_or_nothing';
}

export interface TrueFalseContent {
    readonly correct: boolean;
    readonly feedbackTrue: string | null;
    readonly feedbackFalse: string | null;
}

export interface AcceptedText {
    readonly text: string;
    readonly fraction: number;
    readonly feedback: string | null;
}

export interface ShortAnswerContent {
    readonly answers: readonly AcceptedText[];
    readonly caseSensitive: boolean;
    readonly matching: 'none' | 'standard' | 'lenient';
}

export interface AcceptedNumber {
    readonly value: string;
    readonly tolerance: string;
    readonly fraction: number;
    readonly feedback: string | null;
}

export interface NumericalContent {
    readonly answers: readonly AcceptedNumber[];
    readonly units: readonly { readonly unit: string; readonly multiplier: string }[];
}

export interface EssayContent {
    readonly minWords: number | null;
    readonly maxWords: number | null;
    readonly lines: number;
    readonly template: string | null;
    readonly graderInfo: string | null;
}

/** A question's type together with what it holds, so that one can't be read as another. */
export type Content =
    | { readonly kind: 'single_choice' | 'multi_choice'; readonly value: ChoiceContent }
    | { readonly kind: 'true_false'; readonly value: TrueFalseContent }
    | { readonly kind: 'short_answer'; readonly value: ShortAnswerContent }
    | { readonly kind: 'numerical'; readonly value: NumericalContent }
    | { readonly kind: 'essay'; readonly value: EssayContent };

export const emptyChoice: Choice = { id: '', text: '', fraction: 0, feedback: null };

export function emptyContent(kind: QuestionKind): Content {
    if (kind === 'single_choice' || kind === 'multi_choice') {
        return { kind, value: { choices: Array.from({ length: 4 }, () => emptyChoice), shuffle: true, scoring: 'partial' } };
    }

    if (kind === 'true_false') {
        return { kind, value: { correct: true, feedbackTrue: null, feedbackFalse: null } };
    }

    if (kind === 'short_answer') {
        return { kind, value: { answers: [{ text: '', fraction: 1, feedback: null }], caseSensitive: false, matching: 'standard' } };
    }

    if (kind === 'numerical') {
        return { kind, value: { answers: [{ value: '', tolerance: '0', fraction: 1, feedback: null }], units: [] } };
    }

    return { kind, value: { minWords: null, maxWords: null, lines: 10, template: null, graderInfo: null } };
}

/** What the server sent for a question of this kind. */
export function contentOf(kind: QuestionKind, value: Content['value']): Content {
    if ((kind === 'single_choice' || kind === 'multi_choice') && 'choices' in value) {
        return { kind, value };
    }

    if (kind === 'true_false' && 'correct' in value) {
        return { kind, value };
    }

    if (kind === 'short_answer' && 'matching' in value) {
        return { kind, value };
    }

    if (kind === 'numerical' && 'units' in value) {
        return { kind, value };
    }

    return kind === 'essay' && 'lines' in value ? { kind, value } : emptyContent(kind);
}

/**
 * Marks choices as right and shares the mark between them.
 *
 * Every wrong tick of a multiple choice question takes away as much as a right one gives. Otherwise ticking everything
 * would earn the full mark.
 */
export function withRight(kind: 'single_choice' | 'multi_choice', choices: readonly Choice[], right: ReadonlySet<number>): readonly Choice[] {
    const share = right.size === 0 ? 0 : 1 / right.size;
    const wrong = kind === 'multi_choice' && right.size > 0 ? -share : 0;

    return choices.map((choice, index) => ({ ...choice, fraction: right.has(index) ? share : wrong }));
}

export function rightOf(choices: readonly Choice[]): ReadonlySet<number> {
    return new Set(choices.flatMap(({ fraction }, index) => (fraction > 0 ? [index] : [])));
}

/** Whether the shares are not what ticking the right choices gives. */
export function hasOwnShares(kind: 'single_choice' | 'multi_choice', choices: readonly Choice[]): boolean {
    const usual = withRight(kind, choices, rightOf(choices));

    return choices.some(({ fraction }, index) => Math.abs(fraction - (usual[index]?.fraction ?? 0)) > 0.0001);
}

export function toPercent(fraction: number): string {
    return String(Math.round(fraction * 10_000_000) / 100_000);
}

export function isPlain(html: string): boolean {
    return !/<(?!\/?p>)/.test(html) && html.split('<p>').length <= 2;
}

/** The words of a text without formatting. */
export function toPlain(html: string): string {
    return html
        .replaceAll(/<\/?p>/g, '')
        .replaceAll('&nbsp;', '\u00A0')
        .replaceAll('&lt;', '<')
        .replaceAll('&gt;', '>')
        .replaceAll('&quot;', '"')
        .replaceAll('&#039;', "'")
        .replaceAll('&amp;', '&');
}

export function toHtml(plain: string): string {
    return plain === '' ? '' : `<p>${plain.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')}</p>`;
}
