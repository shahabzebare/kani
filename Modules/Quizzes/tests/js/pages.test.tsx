import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { locales } from '@/i18n';

import { router } from '../../../../resources/gallery/inertia';
import * as pages from '../../../../resources/gallery/pages/Quizzes';
import { renderPage } from '../../../../tests/js/render';
import AttemptPageView from '../../resources/js/pages/Attempt';
import Extensions from '../../resources/js/pages/Extensions';
import Quiz from '../../resources/js/pages/Quiz';
import Receipt from '../../resources/js/pages/Receipt';
import RegradePreview from '../../resources/js/pages/RegradePreview';

const { attemptPage, quizPage, pickedQuestions, quizExtensionsProps, regradeRow, regradePage, ...allPages } = pages;
const { CorrectMarks, CorrectMarksPreview, ExamPage, MarkingQueue, NewQuiz, QuizExtensions, QuizForStaff, QuizLayout, QuizResults, QuizReview } = allPages;

const press = (name: string | RegExp): void => {
    fireEvent.click(screen.getByRole('button', { name }));
};
const type = (label: string | RegExp, value: string): void => {
    fireEvent.change(screen.getByLabelText(label), { target: { value } });
};

const sent = vi.fn<(url: string, options?: RequestInit) => Promise<Response>>();

beforeEach(() => {
    sent.mockReset().mockImplementation(async (url) => {
        const reply = url.endsWith('/submit') ? { code: 'Q-7-4F2A' } : { status: 'ok', seq: 6, now: Date.now(), deadline: Date.now() + 1_000_000, page: 1, refused: [], questions: [] };

        return Promise.resolve(Response.json(reply));
    });
    vi.stubGlobal('fetch', sent);
});
afterEach(() => {
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
});

describe('every page', () => {
    const all = Object.entries(allPages).flatMap(([name, Page]) => locales.map((locale) => ({ name, Page, locale })));

    it.each(all)('$name has one main heading and all its texts in $locale', async ({ Page, locale }) => {
        const { container } = await renderPage(<Page />, { locale });

        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(container.textContent).not.toMatch(/(?:quizzes|question|ui|status)\.[a-z]|undefined|NaN|:[a-z]+\b/);
    });
});

describe('taking a quiz', () => {
    it('saves an answer when the student moves on, and shows it', async () => {
        await renderPage(<ExamPage />);
        expect(screen.getByText('Saved')).toBeDefined();

        fireEvent.click(screen.getByRole('radio', { name: /Third normal form/ }));
        press('Next');

        await waitFor(() => {
            expect(sent).toHaveBeenCalled();
        });
        const [url, options] = sent.mock.calls[0] ?? ['', undefined];
        expect(url).toBe('/exam/attempts/7/save');
        expect(options?.headers).toMatchObject({ 'X-Attempt-Token': 'gallery' });
        expect(JSON.parse(typeof options?.body === 'string' ? options.body : '')).toMatchObject({ seq: 6, base: 5, answers: { 1: { choice: 'thirdForm' } } });
        expect(screen.getAllByRole('checkbox')).toHaveLength(3);
    });

    it('goes on without a connection and says so', async () => {
        sent.mockRejectedValue(new TypeError('Failed to fetch'));
        await renderPage(<ExamPage />);

        fireEvent.click(screen.getByRole('radio', { name: /Third normal form/ }));
        press('Next');
        expect(await screen.findByText('No connection')).toBeDefined();

        press('Back');
        expect(screen.getByRole<HTMLInputElement>('radio', { name: /Third normal form/ }).checked).toBe(true);
    });

    it('says how many questions are empty before it hands in, and then opens the receipt', async () => {
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(<ExamPage />);

        press('Hand in');
        const dialog = within(screen.getByRole('dialog'));
        expect(dialog.getByText(/^4 questions have no answer yet/)).toBeDefined();
        fireEvent.click(dialog.getByRole('button', { name: 'Hand in' }));

        await waitFor(() => {
            expect(visit).toHaveBeenCalledWith('/attempts/7', { replace: true });
        });
        expect(sent.mock.calls.map(([url]) => url)).toEqual(['/exam/attempts/7/submit']);
    });

    it('offers the attempt back when it is open somewhere else', async () => {
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        sent.mockImplementation(async () => Promise.resolve(Response.json({ status: 'stale' }, { status: 409 })));
        await renderPage(<ExamPage />);

        press('Next');
        fireEvent.click(screen.getAllByRole('checkbox')[0] ?? document.body);
        press('Next');
        fireEvent.click(await screen.findByRole('button', { name: 'Continue here' }));

        expect(visit).toHaveBeenCalledWith('/attempts/7', { replace: true });
    });

    it('asks before a page that nobody can open again', async () => {
        await renderPage(<AttemptPageView title="Quiz" quizId={7} attempt={{ ...attemptPage('en', Date.now()), isSequential: true }} />);
        expect(screen.queryByRole('button', { name: 'Back' })).toBeNull();
        expect(screen.getByText('Page 1 of 6')).toBeDefined();

        press('Next');
        expect(screen.getByRole('dialog').textContent).toContain("You can't come back to this page.");
    });
});

describe('the quiz page', () => {
    it('starts with the password', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<Quiz {...quizPage('en')} facts={{ ...quizPage('en').facts, opensAt: null, closesAt: null }} />);

        type('Quiz password', 'tulip');
        press('Start the quiz');

        expect(post).toHaveBeenCalledWith('/quizzes/7/attempts', { password: 'tulip' }, undefined);
    });

    it.each([
        [{ opensAt: '2999-01-01T00:00:00Z' }, /^This quiz opens/],
        [{ closesAt: '2020-01-01T00:00:00Z', opensAt: null }, 'This quiz has closed.'],
        [{ attemptsAllowed: 1, opensAt: null, closesAt: null }, 'You have no attempts left.'],
    ])('says why nobody can start: %o', async (facts, words) => {
        await renderPage(<Quiz {...quizPage('en')} facts={{ ...quizPage('en').facts, ...facts }} />);

        expect(screen.getByText(words)).toBeDefined();
        expect(screen.queryByRole('button', { name: 'Start the quiz' })).toBeNull();
    });

    it('lets teachers try it', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<QuizForStaff />);

        press('Try it as a student');

        expect(post).toHaveBeenCalledWith('/quizzes/7/preview', {}, undefined);
    });
});

describe('the settings', () => {
    it('fills in what each kind of quiz needs, and sends empty fields as nothing', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<NewQuiz />);

        fireEvent.click(screen.getByRole('radio', { name: /^Practice/ }));
        type('Title', 'Week 3');
        type('Points for the whole quiz', '٢٠');
        type('Only from these networks', '10.20.0.0/16\n10.30.0.5');
        press('Save and choose questions');

        expect(post.mock.calls[0]).toMatchObject([
            '/sections/12/quizzes',
            {
                details: { title: 'Week 3', isVisible: true },
                preset: 'practice',
                timeLimit: null,
                attempts: null,
                maxPoints: '20',
                password: null,
                networks: ['10.20.0.0/16', '10.30.0.5'],
                review: 'practice',
            },
            undefined,
        ]);
    });
});

describe('the questions of a quiz', () => {
    it('moves, removes and marks them', async () => {
        const send = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<QuizLayout />);
        expect(screen.getByRole<HTMLButtonElement>('button', { name: 'Save' }).disabled).toBe(true);

        press('Move question 1 down');
        press('Remove question 3');
        type('Mark of question 1', '3');
        press('Save');

        expect(send.mock.calls[0]?.[1]).toEqual({
            version: 3,
            slots: [
                { id: 2, questionId: 2, categoryId: null, withSubcategories: false, maxMark: '3' },
                { id: 1, questionId: 1, categoryId: null, withSubcategories: false, maxMark: '2' },
                { id: 9, questionId: null, categoryId: 2, withSubcategories: true, maxMark: '2' },
            ],
        });
    });

    it('adds questions from the bank', async () => {
        sent.mockImplementation(async () => Promise.resolve(Response.json(pickedQuestions('en'))));
        await renderPage(<QuizLayout />);

        press('Add questions');
        const dialog = within(screen.getByRole('dialog'));
        const choice = await dialog.findByRole('checkbox', { name: /Which SQL word/ });
        expect(dialog.getByRole<HTMLInputElement>('checkbox', { name: /Which form requires/ }).disabled).toBe(true);
        fireEvent.click(choice);
        fireEvent.click(dialog.getByRole('button', { name: 'Add 1 question' }));

        expect(screen.queryByRole('dialog')).toBeNull();
        expect(screen.getByRole('link', { name: /Which SQL word/ })).toBeDefined();
        expect(sent.mock.calls[0]?.[0]).toBe('/courses/1/questions/pick');
    });

    it('adds no more random questions than there are', async () => {
        await renderPage(<QuizLayout />);

        press('Add random questions');
        const dialog = within(screen.getByRole('dialog'));
        const add = dialog.getByRole<HTMLButtonElement>('button', { name: 'Add' });
        expect(dialog.getByText('14 ready questions')).toBeDefined();
        fireEvent.change(dialog.getByLabelText('How many'), { target: { value: '15' } });
        expect(add.disabled).toBe(true);
        fireEvent.change(dialog.getByLabelText('How many'), { target: { value: '2' } });
        fireEvent.click(add);

        expect(screen.getAllByText(/^Random question from “Database/)).toHaveLength(2);
    });
});

describe('marking', () => {
    it('sends a mark with a comment', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<MarkingQueue />);
        expect(screen.getByRole('heading', { name: '7KQ2' })).toBeDefined();

        type('Mark, up to 10', '7.5');
        type('Comment for the student', 'Good.');
        press('Save');

        expect([...put.mock.calls, ...post.mock.calls][0]?.[0]).toBe('/attempts/3/questions/6/mark');
        expect([...put.mock.calls, ...post.mock.calls][0]?.[1]).toMatchObject({ mark: '7.5', comment: 'Good.' });
    });

    it('decides about a late answer', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        await renderPage(<QuizReview />);

        press('Use this answer');

        expect(put).toHaveBeenCalledWith('/late-answers/1', { accept: true }, expect.anything());
    });

    it('finds a student', async () => {
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(<QuizResults />);

        type('Name or student number', ' lana ');
        press('Search');

        expect(visit).toHaveBeenCalledWith('/quizzes/7/results?search=lana', expect.anything());
    });
});

describe('correcting marks', () => {
    it('sends only the questions that change', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<CorrectMarks />);
        const check = screen.getByRole<HTMLButtonElement>('button', { name: 'Show what would change' });
        expect(check.disabled).toBe(true);
        expect(screen.getByText('Changed since')).toBeDefined();

        const [first, second] = screen.getAllByRole('combobox', { name: /What to do/ });
        fireEvent.change(first ?? document.body, { target: { value: 'either' } });
        expect(screen.getByText(/No mark goes down/)).toBeDefined();
        fireEvent.change(second ?? document.body, { target: { value: 'full_marks' } });
        fireEvent.change(second ?? document.body, { target: { value: '' } });
        type('Reason', 'Wrong key');
        fireEvent.click(check);

        expect(post.mock.calls[0]?.slice(0, 2)).toEqual(['/quizzes/7/regrades', { reason: 'Wrong key', changes: [{ questionId: 1, correction: 'either' }] }]);
    });

    it('asks before it changes the marks, and says which numbers were seen', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<CorrectMarksPreview />);
        expect(screen.getByText('No mark has changed yet')).toBeDefined();

        press('Change the marks');
        expect(post).not.toHaveBeenCalled();
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Change the marks' }));

        expect(post).toHaveBeenCalledWith('/quiz-regrades/4/confirm', { checks: 1 }, expect.anything());
    });

    it('drops it', async () => {
        const drop = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<CorrectMarksPreview />);
        press("Don't correct");
        expect(drop).toHaveBeenCalledWith('/quiz-regrades/4');
    });

    it.each([
        ['checking', 'Working out the new points', false],
        ['applying', 'Changing the marks', true],
        ['applied', 'The marks are corrected', true],
        ['cancelled', 'This correction was dropped', false],
        ['failed', 'The marks could not be corrected', false],
    ] as const)('offers no decision while it is %s', async (status, title, hasNumbers) => {
        await renderPage(<RegradePreview {...regradePage('en')} regrade={{ ...regradeRow('en'), status }} />);

        expect(screen.getByText(title)).toBeDefined();
        expect(screen.queryByRole('button', { name: 'Change the marks' })).toBeNull();
        expect(screen.queryAllByRole('table')).toHaveLength(hasNumbers ? 1 : 0);
    });

    it('says when the numbers are new, and when nobody is affected', async () => {
        await renderPage(<RegradePreview {...regradePage('en')} regrade={{ ...regradeRow('en'), wasOutdated: true }} students={[]} />);

        expect(screen.getByText('These numbers are new')).toBeDefined();
        expect(screen.getByText("Nobody's points change")).toBeDefined();
    });
});

describe('extensions', () => {
    it('changes what one student has, and leaves the rest as for the class', async () => {
        const save = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<QuizExtensions />);

        press('Actions for Mr. Dilshad Mustafa');
        fireEvent.click(screen.getByRole('menuitem', { name: 'Change' }));
        type('Extra minutes', '20');
        type('Opens', '2026-12-22T08:00');
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Save extension' }));

        expect(save).toHaveBeenCalledWith(
            '/quizzes/7/extensions',
            { opensAt: '2026-12-22T08:00', closesAt: '', extraMinutes: '20', reason: 'Has a medical report', studentIds: [4] },
            expect.anything(),
        );
    });

    it('gives a group another closing time', async () => {
        const save = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<QuizExtensions />);

        press('Give another time');
        fireEvent.click(screen.getByLabelText('A group', { selector: 'input' }));
        fireEvent.change(within(screen.getByRole('dialog')).getByRole('combobox'), { target: { value: '2' } });
        type('Closes', '2027-01-08T10:00');
        type('Reason', 'Power cut');
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Save extension' }));

        expect(save).toHaveBeenCalledWith('/quizzes/7/extensions', { opensAt: '', closesAt: '2027-01-08T10:00', extraMinutes: '', reason: 'Power cut', groupId: 2 }, expect.anything());
    });

    it('says what happens to somebody who is answering before it takes time back', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<QuizExtensions />);

        press('Actions for Lab 2');
        fireEvent.click(screen.getByRole('menuitem', { name: 'Remove extension' }));
        expect(screen.getByRole('dialog').textContent).toContain('Answers that are saved stay.');
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Remove extension' }));

        expect(remove).toHaveBeenCalledWith('/quizzes/7/extensions/2', expect.anything());
    });

    it('asks for no minutes in a quiz without a time limit', async () => {
        await renderPage(<Extensions {...quizExtensionsProps('en')} extensions={[]} groups={[]} holdsAnswers={false} times={{ opensAt: null, closesAt: null, timeLimit: null }} />, {
            props: { errors: { extraMinutes: 'Change at least one time, or add minutes.' } },
        });

        press('Give another time');
        expect(screen.queryByLabelText('Extra minutes')).toBeNull();
        expect(screen.queryByText('Who is it for?')).toBeNull();
        expect(screen.getByText('Change at least one time, or add minutes.')).toBeDefined();
    });

    it('is named beside the times, and says when answers are shown', async () => {
        const { unmount } = await renderPage(<Quiz {...quizPage('en')} facts={{ ...quizPage('en').facts, isExtended: true }} />);
        expect(screen.getByText('Extended')).toBeDefined();
        unmount();

        const [attempt] = quizPage('en').attempts?.rows ?? [];
        expect(attempt).toBeDefined();
        if (attempt !== undefined) {
            await renderPage(
                <Receipt title="Quiz" quizId={7} isPreview={false} attempt={attempt} maxPoints={20} review="exam" closesAt="2026-12-22T09:00:00Z" answersFrom="2099-12-22T09:00:00Z" answered={5} total={6} questions={[]} />,
            );
        }
        expect(screen.getByText(/^You can see the right answers from/)).toBeDefined();
    });
});

describe('one group', () => {
    it('limits the results and the marking', async () => {
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        const { unmount } = await renderPage(<QuizResults />);
        type('Group', '1');
        expect(visit).toHaveBeenLastCalledWith('/quizzes/7/results?group=1', expect.anything());
        unmount();

        await renderPage(<MarkingQueue />);
        type('Group', '0');
        expect(visit).toHaveBeenLastCalledWith('/quizzes/7/grading?slot=6&group=0');
    });
});
