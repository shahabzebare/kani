import { fireEvent, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { locales } from '@/i18n';

import { router } from '../../../../resources/gallery/inertia';
import { BankQuestion, bankPage, EditQuestion, ImportCheck, ImportDone, ImportLetters, ImportQuestions, NewQuestion, QuestionBank } from '../../../../resources/gallery/pages/Questions';
import { renderPage } from '../../../../tests/js/render';
import Index from '../../resources/js/pages/Index';

const press = (name: string | RegExp): void => {
    fireEvent.click(screen.getByRole('button', { name }));
};
const type = (label: string | RegExp, value: string): void => {
    fireEvent.change(screen.getByLabelText(label), { target: { value } });
};

afterEach(() => {
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
});

describe('every page', () => {
    const all = Object.entries({ BankQuestion, EditQuestion, ImportCheck, ImportDone, ImportLetters, ImportQuestions, NewQuestion, QuestionBank }).flatMap(([name, Page]) => locales.map((locale) => ({ name, Page, locale })));

    it.each(all)('$name has one main heading and all its texts in $locale', async ({ Page, locale }) => {
        const { container } = await renderPage(<Page />, { locale });

        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(container.textContent).not.toMatch(/(?:questions?|ui|status)\.[a-z]|undefined|NaN|:[a-z]+\b/);
    });
});

describe('the bank', () => {
    it('filters through the address', async () => {
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(<QuestionBank />);

        type('Find a question', ' sql ');
        press('Search');
        type('Type', 'essay');
        press('Draft');

        expect(visit.mock.calls.map(([url]) => url)).toEqual(['/courses/1/questions?search=sql', '/courses/1/questions?kind=essay', '/courses/1/questions?status=draft']);
    });

    it('moves and retires the ticked questions', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        await renderPage(<QuestionBank />);

        fireEvent.click(screen.getByRole('checkbox', { name: /Which SQL word/ }));
        fireEvent.click(screen.getByRole('checkbox', { name: /Explain how an index/ }));
        expect(screen.getByText('2 questions chosen')).toBeDefined();

        press('Retire');
        press('Move');
        const dialog = within(screen.getByRole('dialog'));
        fireEvent.change(dialog.getByLabelText('Category'), { target: { value: '3' } });
        fireEvent.click(dialog.getByRole('button', { name: 'Move' }));
        expect(put.mock.calls.map(([url, data]) => [url, data])).toEqual([
            ['/courses/1/questions/status', { ids: [4, 6], status: 'hidden' }],
            ['/courses/1/questions/category', { ids: [4, 6], categoryId: 3 }],
        ]);
    });

    it('asks before it deletes', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<QuestionBank />);

        fireEvent.click(screen.getByRole('checkbox', { name: /Which SQL word/ }));
        press('Delete');
        const dialog = within(screen.getByRole('dialog'));
        expect(dialog.getByText('Delete this question?')).toBeDefined();
        fireEvent.click(dialog.getByRole('button', { name: 'Delete' }));

        expect(remove).toHaveBeenCalledWith('/courses/1/questions', expect.objectContaining({ data: { ids: [4] } }));
    });

    it('offers every type for a new question', async () => {
        await renderPage(<QuestionBank />);
        press('New question');

        const links = within(screen.getByRole('dialog')).getAllByRole('link');
        expect(links.map((link) => link.textContent)).toEqual(['Single choice', 'Multiple choice', 'True or false', 'Short answer', 'Number', 'Essay']);
    });

    it('changes categories, but never puts one inside itself', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<QuestionBank />);

        press('Database Systems');
        fireEvent.click(screen.getByRole('menuitem', { name: 'Change category' }));
        const dialog = within(screen.getByRole('dialog'));
        expect(within(dialog.getByLabelText('Inside')).getAllByRole('option')).toHaveLength(1);
        fireEvent.change(dialog.getByLabelText('Name'), { target: { value: 'SQL' } });
        fireEvent.click(dialog.getByRole('button', { name: 'Save' }));

        expect(post.mock.calls[0]?.slice(0, 2)).toEqual(['/question-categories/1', { name: 'SQL', parentId: null }]);
    });

    it('gives readers nothing to change', async () => {
        await renderPage(<Index {...bankPage('en')} canChange={false} />);

        expect(screen.queryByRole('checkbox')).toBeNull();
        expect(screen.queryByRole('button', { name: 'New question' })).toBeNull();
    });
});

describe('the form', () => {
    it('gives the right choice the whole mark', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<NewQuestion />);

        type('Choice 1', 'a < b');
        type('Choice 2', 'b');
        press('Remove choice 4');
        press('Remove choice 3');
        fireEvent.click(screen.getAllByRole('radio', { name: 'Right' })[1] ?? document.body);
        type('Tags', 'SQL، joins, ');
        press('Save');

        expect(post.mock.calls[0]?.slice(0, 2)).toMatchObject([
            '/courses/1/questions',
            {
                kind: 'single_choice',
                tags: ['SQL', 'joins'],
                content: {
                    choices: [
                        { text: '<p>a &lt; b</p>', fraction: 0 },
                        { text: '<p>b</p>', fraction: 1 },
                    ],
                },
            },
        ]);
    });

    it('takes marks away for wrong ticks, unless a teacher sets the shares', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<EditQuestion />);
        const saved = (...fractions: readonly number[]): void => {
            press('Save');
            expect(post.mock.calls.at(-1)?.[1]).toMatchObject({ content: { choices: fractions.map((fraction) => ({ fraction })) } });
        };

        fireEvent.click(screen.getAllByRole('checkbox', { name: 'Right' })[2] ?? document.body);
        saved(1, -1, -1);

        fireEvent.click(screen.getByRole('checkbox', { name: /^Set the shares myself/ }));
        fireEvent.change(screen.getAllByLabelText('Share of the mark, %')[1] ?? document.body, { target: { value: '−25' } });
        saved(1, -0.25, -1);
    });

    it.each([
        ['true_false', { correct: true }],
        ['short_answer', { answers: [{ text: '', fraction: 1, feedback: null }], matching: 'standard' }],
        ['numerical', { answers: [{ value: '', tolerance: '0', fraction: 1, feedback: null }], units: [] }],
        ['essay', { minWords: null, lines: 10 }],
    ])('has fields for %s', async (kind, content) => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<NewQuestion />);

        type('Type', kind);
        press('Save');

        expect(post.mock.calls[0]?.[1]).toMatchObject({ kind, content });
    });

    it('measures every unit against the first', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<NewQuestion />);
        type('Type', 'numerical');

        press('Add a unit');
        type('Unit', 'm');
        press('Add a unit');
        fireEvent.change(screen.getAllByLabelText('Unit')[1] ?? document.body, { target: { value: 'cm' } });
        type('How many make one m', '100');
        press('Save');

        expect(post.mock.calls[0]?.[1]).toMatchObject({ content: { units: [{ unit: 'm', multiplier: '1' }, { unit: 'cm', multiplier: '100' }] } });
    });
});

describe('one question', () => {
    it('is marked by the server like in an exam', async () => {
        const fetched = vi.fn<(url: string, options?: RequestInit) => Promise<Response>>().mockImplementation(async () =>
            Promise.resolve(Response.json({ result: 'partial', fraction: 0.5, feedback: ['<p>Almost.</p>'] })),
        );
        vi.stubGlobal('fetch', fetched);
        await renderPage(<BankQuestion />);

        fireEvent.click(screen.getByRole('radio', { name: /Second normal form/ }));
        press('Check my answer');

        expect(await screen.findByText('Almost.')).toBeDefined();
        expect(screen.getByText('1 / 2')).toBeDefined();
        expect(fetched.mock.calls[0]?.[0]).toBe('/questions/1/versions/12/try');
        expect(fetched.mock.calls[0]?.[1]?.body).toBe('{"answer":{"choice":"bbbbbbbb"}}');
    });

    it('shows the right answer only when asked', async () => {
        await renderPage(<BankQuestion />);
        expect(screen.queryByText('Right answer')).toBeNull();

        press('Show the right answer');

        expect(screen.getByText('Right answer')).toBeDefined();
        expect(screen.getByText(/3NF asks/)).toBeDefined();
    });

    it('says when the server can’t be reached', async () => {
        vi.stubGlobal('fetch', vi.fn<() => Promise<Response>>().mockRejectedValue(new TypeError('Failed to fetch')));
        await renderPage(<BankQuestion />);
        press('Check my answer');

        expect(await screen.findByRole('alert')).toBeDefined();
    });
});
