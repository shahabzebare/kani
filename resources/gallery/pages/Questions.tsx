import type { ComponentProps, ReactNode } from 'react';

import { useLocale, type Locale } from '@/i18n';
import type { CourseHeader } from '@/ui';

import type { Choice } from '../../../Modules/Questions/resources/js/components/content';
import type { BankCategory, QuestionRow } from '../../../Modules/Questions/resources/js/components/types';
import type { ImportItem, ImportSummary } from '../../../Modules/Questions/resources/js/components/importTypes';
import Import from '../../../Modules/Questions/resources/js/pages/Import';
import ImportPreview, { type ImportPreviewProps } from '../../../Modules/Questions/resources/js/pages/ImportPreview';
import Index from '../../../Modules/Questions/resources/js/pages/Index';
import Question from '../../../Modules/Questions/resources/js/pages/Question';
import QuestionForm from '../../../Modules/Questions/resources/js/pages/QuestionForm';
import { sample } from '../text';
import { coursePage } from './Courses';

/** The course of the samples with its question bank. */
export function courseWithBank(locale: Locale): CourseHeader {
    const { course } = coursePage(locale);

    return { ...course, tabs: [...course.tabs, { key: 'questions', label: sample(locale, 'questionBank'), url: '/questions' }] };
}

export function bankCategories(locale: Locale): readonly BankCategory[] {
    return [
        { id: 1, parentId: null, name: sample(locale, 'databases'), depth: 1, questions: 4, ready: 4 },
        { id: 2, parentId: 1, name: sample(locale, 'normalization'), depth: 2, questions: 12, ready: 10 },
        { id: 3, parentId: 1, name: sample(locale, 'dependencies'), depth: 2, questions: 0, ready: 0 },
    ];
}

function row(id: number, values: Pick<QuestionRow, 'kind' | 'name'> & Partial<QuestionRow>): QuestionRow {
    return { id, categoryId: 2, status: 'ready', source: 'manual', version: 1, mark: 1, tags: [], uses: 0, isUsable: true, updatedAt: '2026-12-20T08:30:00Z', ...values };
}

export function bankPage(locale: Locale): ComponentProps<typeof Index> {
    const s = (key: Parameters<typeof sample>[1]): string => sample(locale, key);

    return {
        course: courseWithBank(locale),
        categories: bankCategories(locale),
        questions: [
            row(1, { kind: 'single_choice', name: s('question'), uses: 2, tags: ['3NF'], mark: 2 }),
            row(2, { kind: 'multi_choice', name: s('keysRight'), uses: 1 }),
            row(3, { kind: 'true_false', name: s('nullKey'), status: 'draft', source: 'ai_draft', isUsable: false }),
            row(4, { kind: 'short_answer', name: s('keyword') }),
            row(5, { kind: 'numerical', name: s('howManyRows'), mark: 1.5 }),
            row(6, { kind: 'essay', name: s('explainIndex'), mark: 10, uses: 1 }),
        ],
        pages: { page: 1, perPage: 50, total: 6 },
        filter: { category: null, kind: null, status: null, search: null },
        canChange: true,
    };
}

export function QuestionBank(): ReactNode {
    return <Index {...bankPage(useLocale().locale)} />;
}

export function BankQuestion(): ReactNode {
    const { locale } = useLocale();
    const s = (key: Parameters<typeof sample>[1]): string => sample(locale, key);
    const version = { name: s('question'), author: s('rezan'), createdAt: '2026-12-20T08:30:00Z' };

    return (
        <Question
            course={courseWithBank(locale)}
            id={1}
            name={s('question')}
            shownId={12}
            mark={2}
            question={{
                versionId: 12,
                kind: 'single_choice',
                text: `<p>${s('question')}</p>`,
                options: [
                    { id: 'aaaaaaaa', text: `<p>${s('firstForm')}</p>` },
                    { id: 'bbbbbbbb', text: `<p>${s('secondForm')}</p>` },
                    { id: 'cccccccc', text: `<p>${s('thirdForm')}</p>` },
                    { id: 'dddddddd', text: `<p>${s('noForm')}</p>` },
                ],
                minWords: null,
                maxWords: null,
                lines: null,
                template: null,
            }}
            answerKey={{ correctOptions: ['bbbbbbbb'], acceptedTexts: [], generalFeedback: `<p>${s('thirdFormHint')}</p>`, graderInfo: null }}
            versions={[
                { ...version, id: 12, version: 2, status: 'ready', isUsed: true },
                { ...version, id: 11, version: 1, status: 'hidden', isUsed: false },
            ]}
            uses={[{ title: s('quiz4'), url: '/quiz-staff', attempts: 38 }]}
            canChange
        />
    );
}

export function NewQuestion(): ReactNode {
    const { locale } = useLocale();

    return <QuestionForm course={courseWithBank(locale)} categories={bankCategories(locale)} kind="single_choice" categoryId={2} question={null} uses={[]} action="/courses/1/questions" />;
}

function choice(id: string, text: string, fraction: number): Choice {
    return { id, text: `<p>${text}</p>`, fraction, feedback: null };
}

export function EditQuestion(): ReactNode {
    const { locale } = useLocale();
    const s = (key: Parameters<typeof sample>[1]): string => sample(locale, key);

    return (
        <QuestionForm
            course={courseWithBank(locale)}
            categories={bankCategories(locale)}
            kind="multi_choice"
            categoryId={2}
            question={{
                name: s('keysRight'),
                text: `<p>${s('keysRight')}</p>`,
                generalFeedback: '',
                defaultMark: 1,
                content: { choices: [choice('aaaaaaaa', s('studentNumber'), 0.5), choice('bbbbbbbb', s('birthday'), -0.5), choice('cccccccc', s('emailAddress'), 0.5)], shuffle: true, scoring: 'partial' },
                status: 'ready',
                source: 'manual',
                version: 2,
                tags: ['SQL'],
            }}
            uses={[{ title: s('quiz4'), url: '/quiz-staff', attempts: 38 }]}
            action="/questions/2"
        />
    );
}

function importSummary(values: Partial<ImportSummary> = {}): ImportSummary {
    return {
        id: 7,
        fileName: 'questions-CS301-top-20261224.xml',
        status: 'preview_ready',
        samples: [],
        counts: { ok: 41, warning: 3, duplicate: 1, error: 1, unsupported: 12 },
        failure: null,
        failureDetail: null,
        createdAt: '2026-12-24T09:10:00Z',
        expiresAt: '2027-01-23T09:10:00Z',
        ...values,
    };
}

function importItem(position: number, values: Pick<ImportItem, 'name' | 'status'> & Partial<ImportItem>): ImportItem {
    return {
        id: position,
        position,
        line: position * 24,
        sourceType: 'multichoice',
        kind: 'single_choice',
        category: null,
        isWanted: values.status === 'ok' || values.status === 'warning',
        notes: [],
        question: null,
        answerKey: null,
        duplicateOf: null,
        questionId: null,
        ...values,
    };
}

export function importPreview(locale: Locale, summary: Partial<ImportSummary> = {}): ImportPreviewProps {
    const s = (key: Parameters<typeof sample>[1]): string => sample(locale, key);

    return {
        course: courseWithBank(locale),
        import: importSummary(summary),
        items: [
            importItem(1, {
                name: s('question'),
                status: 'ok',
                category: s('normalization'),
                question: {
                    versionId: 0,
                    kind: 'single_choice',
                    text: `<p>${s('question')}</p>`,
                    options: [
                        { id: 'aaaaaaaa', text: `<p>${s('firstForm')}</p>` },
                        { id: 'bbbbbbbb', text: `<p>${s('secondForm')}</p>` },
                    ],
                    minWords: null,
                    maxWords: null,
                    lines: null,
                    template: null,
                },
                answerKey: { correctOptions: ['bbbbbbbb'], acceptedTexts: [], generalFeedback: `<p>${s('thirdFormHint')}</p>`, graderInfo: null },
            }),
            importItem(2, { name: s('keysRight'), status: 'warning', kind: 'multi_choice', category: s('normalization'), notes: [{ code: 'image_missing', params: { name: 'er-diagram.png' } }] }),
            importItem(3, { name: s('dependencies'), status: 'unsupported', sourceType: 'matching', kind: null, notes: [{ code: 'unsupported', params: {} }] }),
            importItem(4, { name: s('howManyRows'), status: 'error', sourceType: 'numerical', kind: 'numerical', notes: [{ code: 'no_answers', params: {} }] }),
            importItem(5, { name: s('explainIndex'), status: 'duplicate', kind: 'essay', duplicateOf: 6 }),
        ],
        pages: { page: 1, perPage: 50, total: 58 },
        status: null,
        wanted: 44,
        unsupported: { cloze: 8, matching: 3, coderunner: 1 },
        fileCategories: [
            { id: 1, name: s('normalization'), depth: 1, questions: 40, categoryId: 2 },
            { id: 2, name: s('dependencies'), depth: 2, questions: 4, categoryId: null },
        ],
        categories: bankCategories(locale),
    };
}

export function ImportQuestions(): ReactNode {
    const { locale } = useLocale();

    return (
        <Import
            course={courseWithBank(locale)}
            categories={bankCategories(locale)}
            categoryId={2}
            maxBytes={50 * 1024 * 1024}
            recent={[importSummary({ status: 'completed' }), importSummary({ id: 6, fileName: 'midterm-2019.gift', status: 'awaiting_encoding', createdAt: '2026-12-22T09:10:00Z' })]}
        />
    );
}

export function ImportCheck(): ReactNode {
    return <ImportPreview {...importPreview(useLocale().locale)} />;
}

export function ImportLetters(): ReactNode {
    return (
        <ImportPreview
            {...importPreview(useLocale().locale, {
                status: 'awaiting_encoding',
                fileName: 'midterm-2019.gift',
                samples: [
                    { encoding: 'windows-1256', lines: ['ما هي عاصمة العراق؟'] },
                    { encoding: 'windows-1252', lines: ['ãÇ åí ÚÇÕãÉ ÇáÚÑÇÞ¿'] },
                    { encoding: 'ISO-8859-6', lines: ['ك… هو ظ…صكة …ظظ…'] },
                ],
            })}
        />
    );
}

export function ImportDone(): ReactNode {
    const preview = importPreview(useLocale().locale, { status: 'completed', counts: { imported: 44, skipped: 1, error: 1, unsupported: 12 } });

    return (
        <ImportPreview
            {...preview}
            items={preview.items.map((item) => (item.isWanted ? { ...item, status: 'imported', question: null, questionId: item.id } : item))}
        />
    );
}
