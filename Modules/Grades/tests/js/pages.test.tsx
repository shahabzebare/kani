import { act, createEvent, fireEvent, screen, waitFor, within } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { locales } from '@/i18n';

import { onRequest, router, type GalleryRequest } from '../../../../resources/gallery/inertia';
import * as pages from '../../../../resources/gallery/pages/Grades';
import { sample } from '../../../../resources/gallery/text';
import { renderPage } from '../../../../tests/js/render';
import { typedNumber } from '../../resources/js/components/western';
import Column from '../../resources/js/pages/Column';
import Gradebook from '../../resources/js/pages/Gradebook';
import History from '../../resources/js/pages/History';
import MyCourse from '../../resources/js/pages/MyCourse';
import MyGrades from '../../resources/js/pages/MyGrades';
import Setup from '../../resources/js/pages/Setup';

const { GradebookSetup, GradeColumn, GradeHistory, Grades, OwnCourseGrades, OwnGrades, StudentGrades, averages, details, gradebook, marksPage, report, rows } = pages;
const allPages = { GradebookSetup, GradeColumn, GradeHistory, Grades, OwnCourseGrades, OwnGrades, StudentGrades };
const say = (key: Parameters<typeof sample>[1]): string => sample('en', key);

/** The open dialog, or the page. A real dialog keeps the page behind it out of reach. */
function front(): Pick<typeof screen, 'getByRole' | 'getByLabelText'> {
    return within(screen.queryByRole('dialog') ?? document.body);
}

const press = (name: string | RegExp): void => {
    fireEvent.click(front().getByRole('button', { name }));
};
const tick = (label: string | RegExp): void => {
    fireEvent.click(front().getByLabelText(label));
};
const choose = (name: string): void => {
    fireEvent.click(screen.getByRole('menuitem', { name }));
};
const type = (label: string | RegExp, value: string): void => {
    fireEvent.change(front().getByLabelText(label), { target: { value } });
};
const mark = (student: string, column = 'Midterm exam'): HTMLInputElement => screen.getByLabelText<HTMLInputElement>(`${student}, ${column}`);

function typeMark(student: string, value: string): void {
    fireEvent.focus(mark(student));
    fireEvent.change(mark(student), { target: { value } });
    fireEvent.blur(mark(student));
}

const paste = (student: string, text: string): boolean => {
    const event = createEvent.paste(mark(student), { clipboardData: { getData: () => text } });
    fireEvent(mark(student), event);

    return event.defaultPrevented;
};

const openMark = async (name: string | RegExp): Promise<HTMLElement> => {
    press(name);

    return screen.findByRole('dialog');
};

const menu = (name: string): void => {
    press(`Actions for ${name}`);
};

function wide(matches: boolean): void {
    vi.stubGlobal('matchMedia', () => ({ matches, addEventListener: () => undefined, removeEventListener: () => undefined }));
}

/** The server refuses, the way Inertia's client reports it. */
function refusal(errors: Readonly<Record<string, readonly string[]>>): Error {
    return Object.assign(new Error('refused'), { response: { status: 422, data: JSON.stringify({ message: '', errors }) } });
}

function watchRequests(answer: (request: GalleryRequest) => unknown): GalleryRequest[] {
    const requests: GalleryRequest[] = [];
    onRequest((request) => {
        requests.push(request);

        return answer(request);
    });

    return requests;
}

function refuses(options: unknown): options is { readonly onError: (errors: Readonly<Record<string, string>>) => void } {
    return typeof options === 'object' && options !== null && 'onError' in options;
}

const avin = rows(say)[0];

if (avin === undefined) {
    throw new Error('The samples have students.');
}

beforeEach(() => {
    wide(true);
});

afterEach(() => {
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
    vi.useRealTimers();
});

describe('every page', () => {
    const all = Object.entries(allPages).flatMap(([name, Page]) => [true, false].flatMap((isWide) => locales.map((locale) => ({ name, Page, locale, isWide }))));

    it.each(all)('$name has one main heading and all its texts in $locale, wide: $isWide', async ({ Page, locale, isWide }) => {
        wide(isWide);
        const { container } = await renderPage(<Page />, { locale });

        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(container.textContent).not.toMatch(/grades\.[a-z]|undefined|NaN|:[a-z]+\b/);
    });
});

describe('typing marks', () => {
    it('saves a mark when the teacher leaves the field, with the version that was seen', async () => {
        await renderPage(<Grades />);
        const requests = watchRequests(() => ({ rows: [{ ...avin, cells: { ...avin.cells, 13: { points: '27', version: 2, flags: [] } }, running: '90' }], errors: {}, conflicts: [] }));

        typeMark('Avin Mohammed', ' 27 ');
        expect(screen.getByText('Saving…')).toBeDefined();
        await screen.findByText('90%');

        expect(requests).toEqual([
            { method: 'put', url: '/courses/1/grades/columns/13/marks', data: { marks: [{ userId: 101, points: '27', version: 1 }] }, headers: { Accept: 'application/json' } },
        ]);
        expect(mark('Avin Mohammed').value).toBe('27');

        // The next change builds on the new version.
        typeMark('Avin Mohammed', '28');
        await waitFor(() => {
            expect(requests).toHaveLength(2);
        });
        expect(requests[1]?.data).toEqual({ marks: [{ userId: 101, points: '28', version: 2 }] });
    });

    it('saves nothing when nothing changed or Escape is pressed', async () => {
        await renderPage(<Grades />);
        const requests = watchRequests(() => ({}));

        typeMark('Avin Mohammed', '24');
        fireEvent.change(mark('Avin Mohammed'), { target: { value: '9' } });
        fireEvent.keyDown(mark('Avin Mohammed'), { key: 'Escape' });
        fireEvent.blur(mark('Avin Mohammed'));

        expect(mark('Avin Mohammed').value).toBe('24');
        expect(requests).toEqual([]);
    });

    it('moves up and down with Enter and the arrows', async () => {
        await renderPage(<Grades />);
        const [first, second, third] = [mark('Avin Mohammed'), mark('Zana Ahmed'), mark('Lana Yousif')];

        act(() => {
            first.focus();
        });
        fireEvent.keyDown(first, { key: 'Enter' });
        expect(document.activeElement).toBe(second);
        fireEvent.keyDown(second, { key: 'ArrowDown' });
        expect(document.activeElement).toBe(third);
        fireEvent.keyDown(third, { key: 'Enter' });
        expect(document.activeElement).not.toBe(third);
        fireEvent.keyDown(third, { key: 'ArrowUp' });
        expect(document.activeElement).toBe(second);
        fireEvent.keyDown(second, { key: 'Enter', shiftKey: true });
        expect(document.activeElement).toBe(first);
        fireEvent.keyDown(first, { key: 'a' });
        expect(document.activeElement).toBe(first);
    });

    it('says why a mark was refused and keeps what was typed', async () => {
        await renderPage(<Grades />);
        const requests = watchRequests(() => ({ rows: [avin], errors: { 101: 'The maximum is 30.' }, conflicts: [] }));

        typeMark('Avin Mohammed', '31');
        await screen.findByText('The maximum is 30.');
        expect(mark('Avin Mohammed').value).toBe('31');
        expect(mark('Avin Mohammed').getAttribute('aria-invalid')).toBe('true');

        // Typing the same again tries again.
        fireEvent.change(mark('Avin Mohammed'), { target: { value: '3' } });
        typeMark('Avin Mohammed', '31');
        await waitFor(() => {
            expect(requests).toHaveLength(2);
        });
    });

    it('shows the new mark when someone else changed it first', async () => {
        await renderPage(<Grades />);
        watchRequests(() => ({ rows: [{ ...avin, cells: { ...avin.cells, 13: { points: '20', version: 5, flags: [] } } }], errors: {}, conflicts: [101] }));

        typeMark('Avin Mohammed', '27');
        await screen.findByText(/yours \(27\) was not saved/);
        expect(mark('Avin Mohammed').value).toBe('20');
    });

    it('says when a conflict is about an empty mark', async () => {
        await renderPage(<Grades />);
        watchRequests(() => ({ rows: [], errors: {}, conflicts: [101] }));

        typeMark('Avin Mohammed', '');
        expect(await screen.findByText(/yours \(–\) was not saved/)).toBeDefined();
    });

    it('keeps marks that a lost connection did not save, and sends them again', async () => {
        await renderPage(<Grades />);
        watchRequests(() => {
            throw new Error('offline');
        });

        typeMark('Avin Mohammed', '27');
        typeMark('Zana Ahmed', '13');
        await screen.findByText('2 marks are not saved');
        expect(mark('Zana Ahmed').value).toBe('13');

        const requests = watchRequests(() => ({ rows: [], errors: {}, conflicts: [] }));
        press('Try again');
        await waitFor(() => {
            expect(screen.queryByText(/not saved/)).toBeNull();
        });
        expect(requests[0]?.data).toEqual({
            marks: [
                { userId: 101, points: '27', version: 1 },
                { userId: 102, points: '13', version: 1 },
            ],
        });
    });

    it.each([
        ['the whole request is refused', refusal({ marks: ['This column is locked.'] }), 'This column is locked.'],
        ['the answer is a page of something else', Object.assign(new Error('gateway'), { response: { data: '<html>' } }), 'Not saved. Try again.'],
    ])('explains when %s', async (_name, error, text) => {
        await renderPage(<Grades />);
        watchRequests(() => {
            throw error;
        });

        typeMark('Avin Mohammed', '27');
        expect(await screen.findByText(text)).toBeDefined();
    });

    it('does not take an unexpected answer for a saved mark', async () => {
        await renderPage(<Grades />);
        watchRequests(() => ({ ok: true }));

        typeMark('Avin Mohammed', '27');
        expect(await screen.findByText('Not saved. Try again.')).toBeDefined();
    });

    it('ignores an answer about a mark that was typed again', async () => {
        await renderPage(<Grades />);
        const requests = watchRequests(() => ({ rows: [], errors: requests.length === 1 ? { 101: 'Too late.' } : {}, conflicts: [] }));

        typeMark('Avin Mohammed', '26');
        typeMark('Avin Mohammed', '27');
        await waitFor(() => {
            expect(requests).toHaveLength(2);
        });
        expect(screen.queryByText('Too late.')).toBeNull();
    });

    it('keeps the newest mark when an older page arrives late', async () => {
        const props = marksPage('en');
        const { rerender } = await renderPage(<Gradebook {...props} canExport />);
        watchRequests(() => ({ rows: [{ ...avin, cells: { ...avin.cells, 13: { points: '27', version: 2, flags: [] } } }], errors: {}, conflicts: [] }));
        typeMark('Avin Mohammed', '27');
        await waitFor(() => {
            expect(screen.queryByText('Saving…')).toBeNull();
        });

        await renderAgain(rerender, <Gradebook {...props} rows={rows(say)} canExport />);
        expect(mark('Avin Mohammed').value).toBe('27');

        const newer = rows(say).map((row) => ({ ...row, cells: { ...row.cells, 13: { points: '29', version: 3, flags: [] } } }));
        await renderAgain(rerender, <Gradebook {...props} rows={newer} canExport />);
        expect(mark('Avin Mohammed').value).toBe('29');
    });
});

async function renderAgain(rerender: (page: React.ReactNode) => void, page: React.ReactNode): Promise<void> {
    const { Providers } = await import('@/shell/Providers');
    rerender(<Providers>{page}</Providers>);
}

describe('pasting from a spreadsheet', () => {
    it('fills the students below, skips empty lines and says what did not fit', async () => {
        await renderPage(<Grades />);
        const requests = watchRequests(() => ({ rows: [], errors: {}, conflicts: [] }));

        expect(paste('Zana Ahmed', '14\r\n\r\n15\r\n16\r\n')).toBe(true);
        expect(await screen.findByText('1 mark pasted. 2 lines did not fit on this page.')).toBeDefined();
        await waitFor(() => {
            expect(requests).toHaveLength(1);
        });
        expect(requests[0]?.data).toEqual({ marks: [{ userId: 102, points: '14', version: 1 }] });
    });

    it('leaves one mark to the browser and refuses several columns', async () => {
        await renderPage(<Grades />);
        const requests = watchRequests(() => ({}));

        expect(paste('Zana Ahmed', '14\n')).toBe(false);
        expect(paste('Zana Ahmed', 'Zana\t14\nLana\t15')).toBe(true);
        expect(screen.getByText(/Copy one column/)).toBeDefined();
        expect(paste('Zana Ahmed', '\n\n14')).toBe(true);
        expect(requests).toEqual([]);
    });
});

describe('one mark', () => {
    it('shows where a changed mark came from, with its history', async () => {
        await renderPage(<Grades />);
        const dialog = await openMark(/Avin Mohammed, Assignment 4/);

        expect(await within(dialog).findByText('Question 4 was counted wrong.', { selector: 'dd' })).toBeDefined();
        expect(within(dialog).getByText('Dr. Rezan Hassan · Tue 15 Dec, 10:20', { selector: 'dd' })).toBeDefined();
        expect(within(dialog).getByRole('link', { name: 'See the whole history' }).getAttribute('href')).toBe('#courses/1/grades/history?student=101&column=12');
        fireEvent.click(within(dialog).getByRole('button', { name: 'Close' }));
        expect(screen.queryByRole('dialog')).toBeNull();
    });

    it('changes the mark of an activity with a reason', async () => {
        await renderPage(<Grades />);
        await openMark(/Avin Mohammed, Quiz 4/);
        fireEvent.click(await screen.findByRole('button', { name: 'Change mark' }));
        type('Mark out of 10', '10');
        type('Reason', 'Counted wrong');
        const requests = watchRequests(() => ({ rows: [{ ...avin, cells: { ...avin.cells, 11: { points: '10', version: 2, flags: ['override'] } } }] }));
        press('Save');

        await waitFor(() => {
            expect(screen.queryByRole('dialog')).toBeNull();
        });
        expect(requests[0]).toMatchObject({
            url: '/courses/1/grades/columns/11/students/101',
            data: { action: 'override', version: 1, points: '10', reason: 'Counted wrong', isReasonVisible: false },
        });
        expect(screen.getByRole('button', { name: /Avin Mohammed, Quiz 4.*10/ })).toBeDefined();
    });

    it('excludes a mark and lets the student read why', async () => {
        await renderPage(<Grades />);
        await openMark('Details: Avin Mohammed, Midterm exam');
        fireEvent.click(await screen.findByRole('button', { name: 'Exclude from total' }));
        type('Reason', 'Ill');
        tick('The student can read the reason');
        const requests = watchRequests(() => {
            throw refusal({ reason: ['Write at least 5 letters.'], version: ['Someone was faster.'] });
        });
        press('Save');

        expect(await screen.findByText('Write at least 5 letters.')).toBeDefined();
        expect(screen.getByText('Someone was faster.')).toBeDefined();
        expect(requests[0]?.data).toMatchObject({ action: 'exclude', reason: 'Ill', isReasonVisible: true });
        press('Back');
        expect(screen.getByRole('button', { name: 'Exclude from total' })).toBeDefined();
    });

    it.each([
        [{ rows: [], errors: { 101: 'The maximum is 30.' }, conflicts: [] }, 'The maximum is 30.'],
        [{ rows: [], errors: {}, conflicts: [101] }, 'Someone else changed this mark. Look at the new one first.'],
        [{}, 'Not saved. Try again.'],
    ])('types a mark of a hand-made column in the dialog too, and says why not: %o', async (answer, text) => {
        await renderPage(<Grades />);
        await openMark('Details: Avin Mohammed, Midterm exam');
        fireEvent.click(await screen.findByRole('button', { name: 'Change mark' }));
        type('Mark out of 30', '31');
        const requests = watchRequests(() => answer);
        press('Save');

        expect(await screen.findByText(text)).toBeDefined();
        expect(requests[0]).toMatchObject({ url: '/courses/1/grades/columns/13/marks', data: { marks: [{ userId: 101, points: '31', version: 1 }] } });
    });

    it('writes a comment', async () => {
        await renderPage(<Grades />);
        await openMark(/Avin Mohammed, Quiz 4/);
        fireEvent.click(await screen.findByRole('button', { name: 'Write comment' }));
        type('Comment', 'Well done');
        const requests = watchRequests(() => ({ rows: [] }));
        press('Save');

        await waitFor(() => {
            expect(requests[0]?.data).toEqual({ action: 'feedback', version: 1, feedback: 'Well done' });
        });
    });

    it('offers only what fits the mark', async () => {
        await renderPage(<Grades />);
        const flagged = (flags: Parameters<typeof details>[2]): void => {
            watchRequests(() => details(say, 11, flags));
        };

        flagged({ points: '7', version: 3, flags: ['override', 'activity_changed', 'absent', 'excluded', 'withheld'] });
        await openMark(/Avin Mohammed, Quiz 4/);
        await screen.findByRole('button', { name: 'Count again' });
        for (const name of ["Use the activity's mark", 'Not absent', 'Show to student']) {
            expect(screen.getByRole('button', { name })).toBeDefined();
        }
        expect(screen.getByText(/The mark in the activity is different/)).toBeDefined();
        press('Close');

        watchRequests(() => ({ ...details(say, 11, { points: '7', version: 3, flags: [] }), isLocked: true }));
        await openMark(/Avin Mohammed, Quiz 4/);
        expect(await screen.findByText('This column is locked.')).toBeDefined();
        expect(screen.queryByRole('button', { name: 'Change mark' })).toBeNull();
        expect(screen.getByRole('button', { name: 'Write comment' })).toBeDefined();
    });

    it('says when a mark can not be opened', async () => {
        await renderPage(<Grades />);
        watchRequests(() => ({}));
        await openMark(/Avin Mohammed, Quiz 4/);

        expect(await screen.findByText(/couldn't open this mark/)).toBeDefined();
    });

    it('brings the report up to date after a change', async () => {
        const reload = vi.spyOn(router, 'reload');
        await renderPage(<StudentGrades />);
        await openMark('Details: Quiz 4: Normalization');
        fireEvent.click(await screen.findByRole('button', { name: 'Mark as absent' }));
        press('Save');

        await waitFor(() => {
            expect(reload).toHaveBeenCalledWith({ only: ['report'] });
        });
        expect(screen.queryByRole('dialog')).toBeNull();
    });
});

describe('the gradebook', () => {
    it('shows assistants everything and lets them type nothing', async () => {
        await renderPage(<Gradebook {...marksPage('en')} canEdit={false} canExport={false} averages={averages} />);

        expect(screen.queryByRole('textbox')).toBeNull();
        expect(screen.queryByRole('button', { name: 'Release grades' })).toBeNull();
        expect(screen.queryByRole('link', { name: 'Export to Excel' })).toBeNull();
        press(/Avin Mohammed, Quiz 4/);
        expect(await screen.findByRole('dialog')).toBeDefined();
        await waitFor(() => {
            expect(screen.queryByText('Loading')).toBeNull();
        });
        expect(screen.queryByRole('button', { name: 'Exclude from total' })).toBeNull();
    });

    it('works before the averages are there', async () => {
        await renderPage(<Gradebook {...marksPage('en')} canExport />);

        expect(screen.queryByText('Class average')).toBeNull();
        expect(screen.getByRole('link', { name: 'Export to Excel' }).getAttribute('href')).toBe('/courses/1/grades/export');
    });

    it('gives phones lists in place of the grid', async () => {
        wide(false);
        await renderPage(<Grades />);

        expect(screen.queryByRole('table')).toBeNull();
        expect(screen.getByRole('link', { name: /Midterm exam/ }).getAttribute('href')).toBe('#courses/1/grades/columns/13');
        expect(screen.getByRole('link', { name: /Avin Mohammed/ }).getAttribute('href')).toBe('#courses/1/grades/students/101');
    });

    it('finds students', async () => {
        const visit = vi.spyOn(router, 'visit');
        await renderPage(<Gradebook {...marksPage('en')} rows={[]} pages={{ page: 1, perPage: 50, total: 120 }} canExport />);
        expect(screen.getByText('No students found')).toBeDefined();
        type('Find a student', ' zana ');
        press('Search');

        expect(visit).toHaveBeenCalledWith('/courses/1/grades?search=zana', { preserveState: true, preserveScroll: true });
    });

    it('starts with adding a column when there is none', async () => {
        const props = marksPage('en');
        const [top] = props.gradebook.parts;

        if (top === undefined) {
            throw new Error('The samples have a course total.');
        }

        const empty = { ...props, gradebook: { ...props.gradebook, parts: [{ ...top, isShown: false }] } };
        const { unmount } = await renderPage(<Gradebook {...empty} canExport />);
        press('Add column');
        expect(screen.getByRole('dialog', { name: 'Add column' })).toBeDefined();
        unmount();

        await renderPage(<Gradebook {...empty} canEdit={false} canExport />);
        expect(screen.queryByRole('button', { name: 'Add column' })).toBeNull();
    });

    it('asks for the totals until they are ready, less and less often', async () => {
        const reload = vi.spyOn(router, 'reload');
        const props = marksPage('en');
        const { unmount } = await renderPage(<Gradebook {...props} gradebook={{ ...props.gradebook, isUpdating: true }} canExport />);
        unmount();
        vi.useFakeTimers();
        await renderPage(<Gradebook {...props} gradebook={{ ...props.gradebook, isUpdating: true }} canExport />);

        expect(screen.getByText('Updating totals…')).toBeDefined();
        vi.advanceTimersByTime(1500);
        expect(reload).toHaveBeenCalledExactlyOnceWith({ only: ['gradebook', 'rows', 'averages'] });
        vi.advanceTimersByTime(1500);
        expect(reload).toHaveBeenCalledTimes(1);
        vi.advanceTimersByTime(1000);
        expect(reload).toHaveBeenCalledTimes(2);
    });

    it('lets a teacher start a failed calculation again', async () => {
        const post = vi.spyOn(router, 'post');
        const props = marksPage('en');
        const failed = { ...props, gradebook: { ...props.gradebook, hasFailed: true } };
        const { unmount } = await renderPage(<Gradebook {...failed} canExport />);
        press('Try again');
        expect(post).toHaveBeenCalledWith('/courses/1/grades/retry', {}, { preserveScroll: true });
        unmount();

        await renderPage(<Gradebook {...failed} canEdit={false} canExport />);
        expect(screen.queryByRole('button', { name: 'Try again' })).toBeNull();
    });
});

describe('one column', () => {
    it('goes to the next column and to a chosen one', async () => {
        const visit = vi.spyOn(router, 'visit');
        await renderPage(<GradeColumn />);

        expect(screen.getByRole('link', { name: 'Previous column' }).getAttribute('href')).toBe('#courses/1/grades/columns/12');
        expect(screen.getByRole('link', { name: 'Next column' }).getAttribute('href')).toBe('#courses/1/grades/columns/15');
        type('Column', '11');
        expect(visit).toHaveBeenCalledWith('/courses/1/grades/columns/11');
        type('Find a student', 'avin');
        press('Search');
        expect(visit).toHaveBeenCalledWith('/courses/1/grades/columns/13?search=avin', { preserveState: true, preserveScroll: true });
    });

    it('says when marks can not be typed', async () => {
        const { unmount } = await renderPage(<Column {...marksPage('en')} columnId={11} />);
        expect(screen.getByText(/The activity gives these marks/)).toBeDefined();
        expect(screen.queryByRole('link', { name: 'Previous column' })).toBeNull();
        unmount();

        await renderPage(<Column {...marksPage('en')} columnId={14} rows={[]} pages={{ page: 1, perPage: 50, total: 60 }} canEdit={false} />);
        expect(screen.getByText('This column is locked.')).toBeDefined();
        expect(screen.queryByRole('link', { name: 'Next column' })).toBeNull();
    });

    it('stays empty when the column is gone', async () => {
        const { container } = await renderPage(<Column {...marksPage('en')} columnId={999} />);

        expect(container.textContent).toBe('');
    });
});

describe('one group', () => {
    it('stays chosen on the way through the gradebook', async () => {
        const visit = vi.spyOn(router, 'visit');
        const page = { ...marksPage('en'), filter: { search: 'a', group: 2 } };
        const groups = { ...page.groups, selected: 2 };
        const { unmount } = await renderPage(<Gradebook {...page} groups={groups} canExport averages={averages} />);

        expect(screen.getByRole('link', { name: 'Export to Excel' }).getAttribute('href')).toBe('/courses/1/grades/export?group=2');
        fireEvent.change(screen.getByLabelText('Group'), { target: { value: '0' } });
        expect(visit).toHaveBeenLastCalledWith('/courses/1/grades?search=a&group=0', { preserveState: true, preserveScroll: true });
        unmount();

        await renderPage(<Column {...page} groups={groups} columnId={13} />);
        fireEvent.change(screen.getByLabelText('Group'), { target: { value: '' } });
        expect(visit).toHaveBeenLastCalledWith('/courses/1/grades/columns/13?search=a', { preserveState: true, preserveScroll: true });
        fireEvent.change(screen.getByLabelText('Column'), { target: { value: '11' } });
        expect(visit).toHaveBeenLastCalledWith('/courses/1/grades/columns/11?group=2');
    });
});

describe('the setup', () => {
    it('adds a column with what the teacher filled in', async () => {
        const post = vi.spyOn(router, 'post');
        await renderPage(<GradebookSetup />);
        menu('Exams');
        choose('Add column');
        type('Name', 'Oral exam');
        type('Maximum', '20');
        type('Pass mark', '10');
        type('Code', 'ORAL');
        type(/^Lock automatically/, '2027-01-31T12:00');
        tick('Counts towards the total');
        tick(/^Extra credit/);
        expect(screen.queryByLabelText('Weight')).toBeNull();
        press('Save');

        expect(post).toHaveBeenCalledWith(
            '/courses/1/grades/columns',
            expect.objectContaining({ name: 'Oral exam', maxPoints: '20', passPoints: '10', code: 'ORAL', categoryId: '3', lockAt: '2027-01-31T12:00', countsTowardsTotal: false, isExtraCredit: true }),
            expect.anything(),
        );
    });

    it('asks what happens to the marks when the maximum changes', async () => {
        const post = vi.spyOn(router, 'post');
        await renderPage(<GradebookSetup />, { props: { errors: { maxChange: 'Choose what happens to the marks.' } } });
        menu('Midterm exam');
        choose('Edit');
        expect(screen.queryByLabelText('Keep them as they are')).toBeNull();
        type('Maximum', '60');
        expect(screen.getByText('Choose what happens to the marks.')).toBeDefined();
        tick('Keep them as they are');
        expect(screen.queryByLabelText('Reason')).toBeNull();
        tick(/^Convert them/);
        type('Reason', 'Other scale');
        press('Save');

        expect(post).toHaveBeenCalledWith('/courses/1/grades/columns/13', expect.objectContaining({ maxPoints: '60', maxChange: 'rescale', reason: 'Other scale' }), expect.anything());
    });

    it('moves an activity to another category and gives it a weight, and nothing more', async () => {
        const post = vi.spyOn(router, 'post');
        await renderPage(<GradebookSetup />);
        menu('Quiz 4: Normalization');
        expect(screen.queryByRole('menuitem', { name: 'Delete' })).toBeNull();
        choose('Edit');
        expect(screen.queryByLabelText('Name')).toBeNull();
        type('Category', '1');
        type('Weight', '10');
        press('Save');

        expect(post).toHaveBeenCalledWith('/courses/1/grades/columns/11', expect.objectContaining({ categoryId: '1', weight: '10' }), expect.anything());
    });

    it('adds and changes categories', async () => {
        const post = vi.spyOn(router, 'post');
        await renderPage(<GradebookSetup />);
        press('Add category');
        type('Name', 'Labs');
        type('Weight', '15');
        type('Lowest marks to leave out', '');
        tick(/^Weighted %/);
        press('Save');
        expect(post).toHaveBeenLastCalledWith('/courses/1/grades/categories', { name: 'Labs', parentId: '1', aggregation: 'weighted', weight: '15', dropLowest: '0' }, expect.anything());
        press('Cancel');

        menu('Exams');
        choose('Edit');
        const parents = within(screen.getByLabelText('Category')).getAllByRole('option');
        expect(parents.map(({ textContent }) => textContent)).toEqual(['No category', 'Coursework']);
        type('Category', '2');
        expect(screen.queryByLabelText('Weight')).toBeNull();
        press('Save');
        expect(post).toHaveBeenLastCalledWith('/courses/1/grades/categories/3', expect.objectContaining({ name: 'Exams', parentId: '2' }), expect.anything());
        press('Cancel');

        menu('Course total');
        expect(screen.queryByRole('menuitem', { name: 'Delete' })).toBeNull();
        choose('Edit');
        expect(screen.queryByLabelText('Name')).toBeNull();
        expect(screen.getByRole('dialog', { name: 'Edit category' })).toBeDefined();
    });

    it('sets all weights of a category at once', async () => {
        const post = vi.spyOn(router, 'post');
        await renderPage(<GradebookSetup />);
        menu('Course total');
        choose('Set weights');
        expect(screen.queryByLabelText('Participation')).toBeNull();
        expect(screen.getByText('The weights add up to 100')).toBeDefined();
        type('Coursework', '٣٠٫٥');
        expect(screen.getByText('The weights add up to 90.5')).toBeDefined();
        type('Exams', '');
        press('Save');

        expect(post).toHaveBeenCalledWith('/courses/1/grades/categories/1/weights', { weights: { category2: '٣٠٫٥' } }, expect.anything());
    });

    it('shows why weights were refused', async () => {
        await renderPage(<GradebookSetup />, { props: { errors: { 'weights.category2': 'Enter a number.' } } });
        menu('Course total');
        choose('Set weights');

        expect(screen.getByText('Enter a number.')).toBeDefined();
    });

    it('releases now, later or never', async () => {
        const post = vi.spyOn(router, 'post');
        await renderPage(<Grades />);
        press('Release grades');
        type('What to release', 'item15');
        press('Release now');
        expect(post).toHaveBeenLastCalledWith('/courses/1/grades/columns/15/release', { state: 'released' }, expect.anything());
        type('What to release', 'category3');
        expect(screen.getByText('This also applies to every column inside.')).toBeDefined();
        tick('At a set time');
        type('Release at', '2027-02-01T09:00');
        press('Plan release');
        expect(post).toHaveBeenLastCalledWith('/courses/1/grades/categories/3/release', { state: 'scheduled', releaseAt: '2027-02-01T09:00' }, expect.anything());
        tick('Not yet, keep it hidden');
        press('Hide');
        expect(post).toHaveBeenLastCalledWith('/courses/1/grades/categories/3/release', { state: 'hidden' }, expect.anything());
    });

    it('warns that releasing one column opens its category', async () => {
        const book = gradebook(say);
        const parts = book.parts.map((part) => (part.type === 'category' && part.id === 3 ? { ...part, releaseState: 'hidden' as const, isShown: false } : part));
        await renderPage(<Setup {...marksPage('en')} gradebook={{ ...book, parts }} letters={[]} />);
        menu('Midterm exam');
        choose('Release grades');

        expect(screen.getByText(/Everything else in them stays hidden/)).toBeDefined();
    });

    it('locks, and asks why when unlocking', async () => {
        const post = vi.spyOn(router, 'post');
        await renderPage(<GradebookSetup />);
        menu('Midterm exam');
        choose('Lock column');
        press('Lock column');
        expect(post).toHaveBeenLastCalledWith('/courses/1/grades/columns/13/lock', { isLocked: true, reason: '' }, expect.anything());
        press('Cancel');
        menu('Participation');
        choose('Unlock column');
        type('Reason', 'Late work');
        press('Unlock column');
        expect(post).toHaveBeenLastCalledWith('/courses/1/grades/columns/14/lock', { isLocked: false, reason: 'Late work' }, expect.anything());
    });

    it('moves and deletes, and says why not', async () => {
        const put = vi.spyOn(router, 'put');
        const remove = vi.spyOn(router, 'delete').mockImplementation((_url, options) => {
            if (refuses(options)) {
                options.onError({ category: 'Move or delete what is in this category first.' });
            }
        });
        await renderPage(<GradebookSetup />);
        menu('Coursework');
        expect(screen.queryByRole('menuitem', { name: 'Move up' })).toBeNull();
        choose('Move down');
        expect(put).toHaveBeenLastCalledWith('/courses/1/grades/categories/2/position', { up: false }, expect.anything());
        menu('Participation');
        expect(screen.queryByRole('menuitem', { name: 'Move down' })).toBeNull();
        choose('Move up');
        expect(put).toHaveBeenLastCalledWith('/courses/1/grades/columns/14/position', { up: true }, expect.anything());
        menu('Exams');
        choose('Delete');
        press('Delete');
        expect(remove).toHaveBeenCalledWith('/courses/1/grades/categories/3', expect.anything());
        expect(await screen.findByText('Move or delete what is in this category first.')).toBeDefined();
        menu('Midterm exam');
        choose('Delete');
        expect(screen.getByText(/The history keeps them/)).toBeDefined();
    });

    it('saves how the course total is counted', async () => {
        const post = vi.spyOn(router, 'post');
        await renderPage(<GradebookSetup />);
        type('The course is out of', '50');
        type('Pass from %', '60');
        type('Decimals in percentages', '2');
        tick(/Extra credit can lift/);
        press('Save');

        expect(post).toHaveBeenCalledWith('/courses/1/grades/settings', { maxPoints: '50', passPercent: '60', displayDecimals: '2', allowOverMax: true }, expect.anything());
    });

    it('points out parts without a weight and drops that do nothing', async () => {
        const book = gradebook(say);
        const parts = book.parts.map((part) => {
            if (part.type === 'category' && part.id === 2) {
                return { ...part, weight: null, category: { ...part.category, dropsLowest: false } };
            }

            return part.type === 'item' && part.id === 14 ? { ...part, weight: null, item: { ...part.item, isExtraCredit: false, countsTowardsTotal: false } } : part;
        });
        await renderPage(<Setup {...marksPage('en')} gradebook={{ ...book, passPercent: null, parts }} letters={[]} canEdit={false} />);

        expect(screen.getAllByText('No weight: counts as 0')).toHaveLength(1);
        expect(screen.getByText('Leaves out nothing: the columns differ')).toBeDefined();
        expect(screen.getByText("Doesn't count")).toBeDefined();
        expect(screen.queryByRole('button', { name: /Actions for/ })).toBeNull();
    });
});

describe('the history', () => {
    it('filters by column and by changed marks, and forgets the student', async () => {
        const visit = vi.spyOn(router, 'visit');
        const sampleProps = { course: marksPage('en').course, lines: [], columns: [{ id: 13, title: 'Midterm exam' }] };
        await renderPage(<History {...sampleProps} older={null} isFirst={false} student="Avin Mohammed" filter={{ student: 101, column: 13, revised: true }} />);

        expect(screen.getByText('Nothing here yet')).toBeDefined();
        expect(screen.getByRole('link', { name: 'Newest' }).getAttribute('href')).toBe('#courses/1/grades/history?student=101&column=13&revised=1');
        type('Column', '');
        expect(visit).toHaveBeenLastCalledWith('/courses/1/grades/history?student=101&revised=1', expect.anything());
        press('Everything');
        expect(visit).toHaveBeenLastCalledWith('/courses/1/grades/history?student=101&column=13', expect.anything());
        press('Show all students');
        expect(visit).toHaveBeenLastCalledWith('/courses/1/grades/history?column=13&revised=1', expect.anything());
        type('Column', '13');
        expect(visit).toHaveBeenLastCalledWith('/courses/1/grades/history?student=101&column=13&revised=1', expect.anything());
    });

    it('puts every kind of change into words', async () => {
        await renderPage(<GradeHistory />);

        expect(screen.getByText('Weighted %').className).toBe('k-old');
        expect(screen.getByText('Wed 10 Feb, 16:00')).toBeDefined();
        expect(screen.getByText('As planned · Mon 14 Dec, 09:00')).toBeDefined();
        expect(screen.getByRole('link', { name: 'Older' }).getAttribute('href')).toBe('#courses/1/grades/history?from=4');
    });

    it('still shows a kind of change it does not know', async () => {
        const line = { id: 1, at: '2026-12-15T10:20:00Z', type: 'resit_added', student: null, part: null, actor: '', source: 'x', reason: null, changes: [{ field: 'attempt', old: '1', new: '' }] };
        await renderPage(
            <History course={marksPage('en').course} lines={[line]} columns={[]} older={null} isFirst student={null} filter={{ student: null, column: null, revised: false }} />,
        );

        expect(screen.getByText('resit_added')).toBeDefined();
        expect(screen.getByText('–')).toBeDefined();
    });
});

describe("the student's own grades", () => {
    it('says that grades can change until the course is done', async () => {
        const { unmount } = await renderPage(<OwnCourseGrades />);
        expect(screen.getByText('Grades can still change')).toBeDefined();
        expect(screen.getByText('No mark yet')).toBeDefined();
        expect(screen.queryByRole('button', { name: /Details/ })).toBeNull();
        unmount();

        const done = { ...report(say, false), official: '86', letter: 'Very good', isPass: true, counted: 4, isUpdating: true };
        await renderPage(<MyCourse course={marksPage('en').course} report={done} />);
        expect(screen.queryByText('Grades can still change')).toBeNull();
        expect(screen.getByText('86%')).toBeDefined();
        expect(screen.getByText('Passed')).toBeDefined();
        expect(screen.getByText('Updating totals…')).toBeDefined();
    });

    it('shows a letter without a pass mark, and a fail', async () => {
        const { unmount } = await renderPage(<MyCourse course={marksPage('en').course} report={{ ...report(say, false), official: '40', letter: 'Fail', isPass: false }} />);
        expect(screen.getByText('Not passed')).toBeDefined();
        unmount();

        await renderPage(<MyCourse course={marksPage('en').course} report={{ ...report(say, false), official: '40', letter: 'Fail' }} />);
        expect(screen.queryByText('Not passed')).toBeNull();
    });

    it('is friendly when there is nothing yet', async () => {
        const { course } = marksPage('en');
        const { unmount } = await renderPage(<MyCourse course={course} report={null} />);
        expect(screen.getByText('No grades yet')).toBeDefined();
        unmount();

        const empty = await renderPage(<MyCourse course={course} report={{ ...report(say, false), running: null, sections: [] }} />);
        expect(screen.getByText('No grades yet')).toBeDefined();
        empty.unmount();

        await renderPage(<MyGrades courses={[]} pages={{ page: 1, perPage: 50, total: 60 }} />);
        expect(screen.getByText('Your grades appear here when you join a course.')).toBeDefined();
    });
});

it('reads numbers in every kind of digits', () => {
    expect(['30', '٣٠٫٥', '۱۲', 'ten', ''].map(typedNumber)).toEqual([30, 30.5, 12, 0, 0]);
});
