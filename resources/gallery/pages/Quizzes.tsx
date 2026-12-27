import { useState, type ComponentProps, type ReactNode } from 'react';

import { useLocale, type Locale } from '@/i18n';
import type { AnswerKey, QuestionKind, StudentQuestion } from '@/ui';

import type { PickedQuestion } from '../../../Modules/Quizzes/resources/js/components/PickQuestions';
import type { AttemptRow, QuizFacts, QuizItem, Regrade as RegradeRow, ReviewQuestion } from '../../../Modules/Quizzes/resources/js/components/types';
import type { AttemptPage } from '../../../Modules/Quizzes/resources/js/exam/types';
import Attempt from '../../../Modules/Quizzes/resources/js/pages/Attempt';
import Extensions from '../../../Modules/Quizzes/resources/js/pages/Extensions';
import Grading from '../../../Modules/Quizzes/resources/js/pages/Grading';
import Layout from '../../../Modules/Quizzes/resources/js/pages/Layout';
import Quiz from '../../../Modules/Quizzes/resources/js/pages/Quiz';
import QuizForm from '../../../Modules/Quizzes/resources/js/pages/QuizForm';
import Receipt from '../../../Modules/Quizzes/resources/js/pages/Receipt';
import Regrade from '../../../Modules/Quizzes/resources/js/pages/Regrade';
import RegradePreview from '../../../Modules/Quizzes/resources/js/pages/RegradePreview';
import Results from '../../../Modules/Quizzes/resources/js/pages/Results';
import Review from '../../../Modules/Quizzes/resources/js/pages/Review';
import { groupPicker, sample, type TextKey } from '../text';
import { bankCategories, courseWithBank } from './Questions';

const minute = 60_000;

function words(locale: Locale): (key: TextKey) => string {
    return (key) => sample(locale, key);
}

function item(locale: Locale): QuizItem {
    return { id: 7, title: sample(locale, 'quiz4'), description: `<p>${sample(locale, 'readingText')}</p>`, showDescription: false, isVisible: true };
}

const facts: QuizFacts = {
    opensAt: '2026-12-22T06:00:00Z',
    closesAt: '2027-01-05T18:00:00Z',
    timeLimit: 30,
    isExtended: false,
    attemptsAllowed: 2,
    gradeMethod: 'highest',
    navigation: 'free',
    review: 'exam',
    questions: 6,
    maxPoints: 20,
    passPoints: 10,
    hasPassword: true,
    hasNetworks: false,
};

const attempt: AttemptRow = {
    id: 3,
    number: 1,
    state: 'graded',
    startedAt: '2026-12-22T07:00:00Z',
    submittedAt: '2026-12-22T07:24:00Z',
    submittedBy: 'student',
    receipt: 'Q-3-9F3A',
    points: 16.5,
    isCounted: true,
    canReview: true,
};

function studentQuestions(locale: Locale): readonly StudentQuestion[] {
    const s = words(locale);
    const make = (kind: QuestionKind, text: TextKey, options: readonly TextKey[] = []): StudentQuestion => ({
        versionId: 1,
        kind,
        text: `<p>${s(text)}</p>`,
        options: kind === 'true_false' ? [{ id: 'true', text: '' }, { id: 'false', text: '' }] : options.map((option) => ({ id: option, text: `<p>${s(option)}</p>` })),
        minWords: kind === 'essay' ? 50 : null,
        maxWords: kind === 'essay' ? 200 : null,
        lines: kind === 'essay' ? 8 : null,
        template: null,
    });

    return [
        make('single_choice', 'question', ['firstForm', 'secondForm', 'thirdForm', 'noForm']),
        make('multi_choice', 'keysRight', ['studentNumber', 'birthday', 'emailAddress']),
        make('true_false', 'nullKey'),
        make('short_answer', 'keyword'),
        make('numerical', 'howManyRows'),
        make('essay', 'explainIndex'),
    ];
}

/** Eighteen minutes are left. */
export function attemptPage(locale: Locale, now: number): AttemptPage {
    const questions = studentQuestions(locale).map((question, index) => ({ position: index + 1, page: index + 1, maxMark: question.kind === 'essay' ? 10 : 2, question }));

    return {
        id: 7,
        token: 'gallery',
        seq: 5,
        now,
        deadline: now + 18 * minute,
        page: 1,
        isSequential: false,
        isPreview: false,
        questions,
        places: questions.map(({ position, page }) => ({ position, page })),
        answers: { 1: { seq: 2, value: { choice: 'secondForm' } }, 3: { seq: 4, value: { choice: 'false' } } },
        flags: [2],
    };
}

function reviewed(locale: Locale): readonly ReviewQuestion[] {
    const s = words(locale);
    const key: AnswerKey = { correctOptions: [], acceptedTexts: [], generalFeedback: null, graderInfo: null };
    const values: readonly Partial<ReviewQuestion>[] = [
        { answer: { choice: 'secondForm' }, mark: 2, result: 'correct', key: { ...key, correctOptions: ['secondForm'] } },
        { answer: { choices: ['studentNumber', 'birthday'] }, mark: 2, correction: 'full_marks' },
        { answer: { choice: 'false' }, mark: 2, result: 'correct', key: { ...key, correctOptions: ['false'] } },
        { answer: { text: 'distinct' }, mark: 2, result: 'correct', key: { ...key, acceptedTexts: ['DISTINCT'] } },
        { answer: null, mark: 0, result: 'not_answered', generalFeedback: '<p>40 × 25 = 1000</p>', key: { ...key, acceptedTexts: ['1000'] } },
        { answer: { text: s('essayAnswer') }, mark: 8, result: 'partial', comment: s('goodComment'), isManual: true, key },
    ];

    return studentQuestions(locale).map((question, index) => ({
        position: index + 1,
        question,
        answer: null,
        isFlagged: false,
        maxMark: question.kind === 'essay' ? 10 : 2,
        mark: null,
        result: null,
        feedback: [],
        generalFeedback: null,
        comment: null,
        key: null,
        revision: 1,
        isManual: false,
        correction: null,
        ...values[index],
    }));
}

export function quizPage(locale: Locale): ComponentProps<typeof Quiz> {
    return {
        course: courseWithBank(locale),
        item: item(locale),
        facts,
        attempts: { rows: [attempt], points: 16.5, running: null },
        staff: null,
    };
}

export function pickedQuestions(locale: Locale): { readonly rows: readonly PickedQuestion[]; readonly total: number } {
    const rows = studentQuestions(locale).map(({ kind, text }, index) => ({ id: index + 1, name: text.replaceAll(/<\/?p>/g, ''), kind, mark: 1, isUsable: kind !== 'true_false' }));

    return { rows, total: rows.length };
}

export function ExamPage(): ReactNode {
    const { locale } = useLocale();
    const [page] = useState(() => attemptPage(locale, Date.now()));

    return <Attempt title={sample(locale, 'quiz4')} quizId={7} attempt={page} />;
}

export function QuizStart(): ReactNode {
    return <Quiz {...quizPage(useLocale().locale)} />;
}

export function QuizForStaff(): ReactNode {
    return (
        <Quiz
            {...quizPage(useLocale().locale)}
            attempts={null}
            staff={{ problem: null, states: { in_progress: 3, needs_grading: 12, graded: 31 }, canEdit: true, canGrade: true, canSeeResults: true, canRegrade: true, isOutdated: true }}
        />
    );
}

export function quizExtensionsProps(locale: Locale): ComponentProps<typeof Extensions> {
    const by = { savedBy: sample(locale, 'rezan'), savedAt: '2026-12-21T10:15:00+03:00' };

    return {
        course: courseWithBank(locale),
        item: item(locale),
        times: { opensAt: facts.opensAt, closesAt: facts.closesAt, timeLimit: facts.timeLimit },
        holdsAnswers: true,
        groups: [{ id: 2, name: sample(locale, 'lab2') }],
        chosen: [],
        pages: { page: 1, perPage: 50, total: 2 },
        extensions: [
            {
                id: 2, studentId: null, groupId: 2, name: sample(locale, 'lab2'), initials: null, studentNumber: null, reason: sample(locale, 'powerCut'), ...by,
                opensAt: null, closesAt: '2027-01-07T18:00:00Z', opensAtLocal: null, closesAtLocal: '2027-01-07T21:00', extraMinutes: null,
            },
            {
                id: 1, studentId: 4, groupId: null, name: sample(locale, 'dilshad'), initials: sample(locale, 'dilshad').slice(0, 1), studentNumber: '20261004', reason: sample(locale, 'medicalReport'), ...by,
                opensAt: null, closesAt: null, opensAtLocal: null, closesAtLocal: null, extraMinutes: 15,
            },
        ],
    };
}

export function QuizExtensions(): ReactNode {
    return <Extensions {...quizExtensionsProps(useLocale().locale)} />;
}

export function QuizReceipt(): ReactNode {
    const { locale } = useLocale();

    return (
        <Receipt title={sample(locale, 'quiz4')} quizId={7} isPreview={false} attempt={attempt} maxPoints={20} review="exam" closesAt="2026-12-22T09:00:00Z" answersFrom={null} answered={5} total={6} questions={reviewed(locale)} />
    );
}

export function NewQuiz(): ReactNode {
    const { locale } = useLocale();

    return <QuizForm course={courseWithBank(locale)} item={null} quiz={null} gradeCategories={[{ id: 1, name: sample(locale, 'quizzes'), depth: 0 }]} action="/sections/12/quizzes" />;
}

export function QuizLayout(): ReactNode {
    const { locale } = useLocale();
    const [first, ...others] = pickedQuestions(locale).rows;
    const slot = { categoryId: null, withSubcategories: false, isReady: true, maxMark: 2 };

    return (
        <Layout
            course={courseWithBank(locale)}
            item={item(locale)}
            slots={[
                ...(first === undefined ? [] : [{ ...slot, id: 1, questionId: first.id, name: first.name, kind: first.kind }]),
                ...others.slice(0, 2).map(({ id, name, kind, isUsable }) => ({ ...slot, id, questionId: id, name, kind, isReady: isUsable })),
                { ...slot, id: 9, questionId: null, categoryId: 2, withSubcategories: true, name: sample(locale, 'normalization'), kind: null },
            ]}
            version={3}
            perPage={2}
            isLocked={false}
            categories={bankCategories(locale)}
        />
    );
}

export function QuizResults(): ReactNode {
    const { locale } = useLocale();
    const s = words(locale);

    return (
        <Results
            course={courseWithBank(locale)}
            item={item(locale)}
            summary={{ running: 1, finished: 43, toGrade: 12, late: 1, average: 14.25, median: 15, highest: 20, lowest: 6.5 }}
            maxPoints={20}
            students={[
                { userId: 1, name: s('avin'), studentNumber: 'CS-2201', attempts: [attempt, { ...attempt, id: 4, number: 2, state: 'needs_grading', points: null }] },
                { userId: 2, name: s('zana'), studentNumber: 'CS-2202', attempts: [{ ...attempt, id: 5, state: 'in_progress', points: null, submittedAt: null, submittedBy: null, receipt: null }] },
                { userId: 3, name: s('lana'), studentNumber: 'CS-2203', attempts: [] },
            ]}
            pages={{ page: 1, perPage: 50, total: 3 }}
            search=""
            groups={groupPicker(locale)}
        />
    );
}

export function QuizReview(): ReactNode {
    const { locale } = useLocale();

    return (
        <Review
            course={courseWithBank(locale)}
            item={item(locale)}
            student={sample(locale, 'avin')}
            attempt={attempt}
            maxPoints={20}
            questions={reviewed(locale)}
            late={[{ id: 1, position: 5, receivedAt: '2026-12-22T07:31:00Z', answer: { text: '1000' }, decision: 'pending' }]}
            events={[
                { kind: 'started', at: '2026-12-22T07:00:00Z', ip: '10.20.4.17' },
                { kind: 'opened', at: '2026-12-22T07:12:00Z', ip: '10.20.4.17' },
                { kind: 'submitted', at: '2026-12-22T07:24:00Z', ip: '10.20.4.17' },
            ]}
            canGrade
        />
    );
}

export function MarkingQueue(): ReactNode {
    const { locale } = useLocale();
    const essay = reviewed(locale).filter(({ position }) => position === 6);

    return (
        <Grading
            course={courseWithBank(locale)}
            item={item(locale)}
            slots={[{ slotId: 6, number: 6, name: sample(locale, 'explainIndex'), waiting: 12, total: 43 }]}
            slotId={6}
            isAll={false}
            answers={essay.map((answer) => ({ attemptId: 3, name: null, code: '7KQ2', answer: { ...answer, mark: null, result: 'needs_grading', comment: null } }))}
            pages={{ page: 1, perPage: 20, total: 12 }}
            groups={groupPicker(locale)}
        />
    );
}

export function regradeRow(locale: Locale): RegradeRow {
    const s = words(locale);

    return {
        id: 4,
        status: 'ready',
        reason: s('regradeReason'),
        changes: [
            { questionId: 1, correction: 'version', name: s('question'), number: 1 },
            { questionId: 2, correction: 'full_marks', name: s('keysRight'), number: 2 },
        ],
        summary: { students: 43, up: 17, down: 5, other: 0, nowPass: 4, nowFail: 1, seen: 22, seenDown: 5, kept: 1, byHand: 2, running: 1 },
        checks: 1,
        wasOutdated: false,
        author: s('lana'),
        createdAt: '2026-12-22T08:00:00Z',
        appliedAt: null,
    };
}

export function CorrectMarks(): ReactNode {
    const { locale } = useLocale();
    const s = words(locale);
    const question = { answers: 43, correction: null, versionId: 2, version: 2, problem: null, isOutdated: false };

    return (
        <Regrade
            course={courseWithBank(locale)}
            item={item(locale)}
            questions={[
                { ...question, id: 1, number: 1, name: s('question'), kind: 'single_choice', editUrl: '/questions/1/edit', options: ['version', 'either', 'full_marks', 'not_counted'], isOutdated: true },
                { ...question, id: 2, number: 2, name: s('keysRight'), kind: 'multi_choice', editUrl: '/questions/2/edit', options: ['full_marks', 'not_counted'], problem: 'same' },
                { ...question, id: 6, number: null, name: s('explainIndex'), kind: 'essay', editUrl: '/questions/6/edit', options: ['original'], correction: 'full_marks', problem: 'essay' },
            ]}
            open={null}
            earlier={[{ ...regradeRow(locale), id: 3, status: 'applied', appliedAt: '2026-12-22T09:00:00Z' }]}
        />
    );
}

export function regradePage(locale: Locale): ComponentProps<typeof RegradePreview> {
    const s = words(locale);

    return {
        course: courseWithBank(locale),
        item: item(locale),
        regrade: regradeRow(locale),
        students: [
            { userId: 2, name: s('zana'), studentNumber: 'CS-2202', oldPoints: 11, newPoints: 9, wasSeen: true, isKept: false },
            { userId: 3, name: s('lana'), studentNumber: 'CS-2203', oldPoints: 14, newPoints: 12, wasSeen: true, isKept: true },
            { userId: 1, name: s('avin'), studentNumber: 'CS-2201', oldPoints: 9.5, newPoints: 13.5, wasSeen: false, isKept: false },
        ],
        pages: { page: 1, perPage: 50, total: 3 },
    };
}

export function CorrectMarksPreview(): ReactNode {
    return <RegradePreview {...regradePage(useLocale().locale)} />;
}
