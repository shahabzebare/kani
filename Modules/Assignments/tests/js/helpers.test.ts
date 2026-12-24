import { describe, expect, it } from 'vitest';

import cases from '../fixtures/word-counts.json';

import { readExtensions, startDraft, toValues } from '../../resources/js/components/assignmentValues';
import { fromSteps, toSteps } from '../../resources/js/components/lateSteps';
import { countWords } from '../../resources/js/countWords';
import { listUrl } from '../../resources/js/listUrl';
import { readPoints } from '../../resources/js/readPoints';

describe('counting words', () => {
    // The PHP test reads the same file, so the student and the server always see the same number.
    it.each(cases)('finds $words words in $html', ({ html, words }) => {
        expect(countWords(html)).toBe(words);
    });
});

describe('reading a grade', () => {
    it.each([
        ['17.5', 17.5],
        [' 17,5 ', 17.5],
        ['١٧٫٥', 17.5],
        ['۱۷', 17],
        ['0', 0],
        ['', null],
        ['21', undefined],
        ['-1', undefined],
        ['1.234', undefined],
        ['ten', undefined],
    ])('reads "%s"', (typed, points) => {
        expect(readPoints(typed, 20)).toBe(points);
    });
});

describe('late steps', () => {
    it('become fields and back again', () => {
        const steps = [
            { upToMinutes: 90, percent: 1 },
            { upToMinutes: 120, percent: 5 },
            { upToMinutes: 2880, percent: 10.5 },
            { upToMinutes: null, percent: 50 },
        ];
        const fields = fromSteps(steps);

        expect(fields.steps.map(({ amount, unit }) => `${amount} ${unit}`)).toEqual(['90 minutes', '2 hours', '2 days']);
        expect(toSteps(fields)).toEqual({ steps: steps.slice(0, 3), finalPercent: 50 });
    });

    it('start empty', () => {
        expect(fromSteps([])).toEqual({ steps: [], finalPercent: '' });
    });
});

describe('the settings form', () => {
    it('reads file types however they are typed', () => {
        expect(readExtensions('.PDF, docx  *.zip، pdf')).toEqual(['pdf', 'docx', 'zip']);
        expect(readExtensions(' ')).toEqual([]);
    });

    it('sends nothing about points when there are none', () => {
        const draft = startDraft({
            title: 'Essay',
            instructions: null,
            fileIds: [],
            isVisible: true,
            alwaysShowInstructions: true,
            opensAt: null,
            dueAt: '2027-01-03T23:59',
            cutoffAt: null,
            acceptsFiles: true,
            acceptsText: false,
            maxFiles: 3,
            maxFileMegabytes: 20,
            allowedExtensions: [],
            wordLimit: null,
            requireSubmit: true,
            requireStatement: true,
            maxPoints: 20,
            passPoints: 10,
            categoryId: 4,
            gradeReleaseMode: 'manual',
            notifyStudents: true,
            notifyGraders: 'none',
            latePenalties: true,
            recalculate: null,
        });

        expect(toValues(draft, ['a'])).toMatchObject({ fileIds: ['a'], opensAt: null, dueAt: '2027-01-03T23:59', maxFiles: 3, wordLimit: null, maxPoints: 20, passPoints: 10, categoryId: 4, latePenalties: true });
        expect(toValues({ ...draft, hasPoints: false }, [])).toMatchObject({ maxPoints: null, passPoints: null, categoryId: null, latePenalties: false });
    });
});

describe('list addresses', () => {
    it('leave out what is usual', () => {
        expect(listUrl('/list', { filter: 'all', page: 1, search: null }, { filter: 'all', page: 1 })).toBe('/list');
        expect(listUrl('/list', { filter: 'late', page: 2 }, { filter: 'all', page: 1 })).toBe('/list?filter=late&page=2');
    });
});
