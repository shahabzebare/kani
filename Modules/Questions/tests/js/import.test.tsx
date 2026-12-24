import { fireEvent, screen, waitFor } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { router } from '../../../../resources/gallery/inertia';
import { ImportCheck, ImportDone, ImportLetters, importPreview, ImportQuestions } from '../../../../resources/gallery/pages/Questions';
import { renderPage } from '../../../../tests/js/render';
import type { UploadedFile } from '@/ui';

import { withChoice, type ImportSummary } from '../../resources/js/components/importTypes';
import ImportPreview from '../../resources/js/pages/ImportPreview';

const upload = vi.hoisted(() => vi.fn<() => Promise<UploadedFile>>());
vi.mock('@/lib/upload', () => ({ uploadFile: upload }));

const press = (name: string | RegExp): void => {
    fireEvent.click(screen.getByRole('button', { name }));
};
const inPlace = { preserveScroll: true, preserveState: true };

const show = async (summary: Partial<ImportSummary>): Promise<void> => {
    await renderPage(<ImportPreview {...importPreview('en', summary)} />);
};

afterEach(() => {
    vi.restoreAllMocks();
});

describe('choosing a file', () => {
    it('sends the uploaded file with the category', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        upload.mockResolvedValue({ id: 'abc', name: 'bank.xml', sizeBytes: 10, mimeType: 'text/xml', url: '/files/abc', canPreview: false });
        const { container } = await renderPage(<ImportQuestions />);

        fireEvent.change(container.querySelector('input[type=file]') ?? container, { target: { files: [new File(['x'], 'bank.xml')] } });
        await screen.findByText('bank.xml');
        await waitFor(() => {
            expect(screen.getByRole<HTMLButtonElement>('button', { name: 'Show the questions' }).disabled).toBe(false);
        });
        fireEvent.click(screen.getByRole('checkbox', { name: /Keep the categories/ }));
        press('Show the questions');

        expect(post).toHaveBeenCalledWith('/courses/1/question-imports', { categoryId: 2, useCategories: false, fileId: 'abc' }, undefined);
    });

    it('refuses other types before the upload, and asks for a file', async () => {
        const { container } = await renderPage(<ImportQuestions />, { props: { errors: { fileId: 'Fill this in.' } } });
        expect(screen.getByRole('alert').textContent).toContain('Choose a file first.');

        fireEvent.change(container.querySelector('input[type=file]') ?? container, { target: { files: [new File(['x'], 'course.mbz')] } });
        expect(screen.getByRole('alert').textContent).toContain('course.mbz');
    });
});

describe('the preview', () => {
    it('says what cannot come in, by type', async () => {
        await renderPage(<ImportCheck />);

        expect(screen.getByText("13 questions can't come in")).toBeTruthy();
        expect(screen.getByText(/^Embedded answers \(Cloze\)/).textContent).toContain('Embedded answers (Cloze): 8');
        expect(screen.getByText(/^: 1$/).textContent).toContain('coderunner: 1');
        expect(screen.getByRole('link', { name: 'Download the list' }).getAttribute('href')).toBe('/question-imports/7/report');
        expect(screen.getByText('Kani has no questions of this type. Write it again as another type.')).toBeTruthy();
        expect(screen.getAllByRole('checkbox', { name: /^Import “/ })).toHaveLength(3);
    });

    it('sends each choice to the server', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        await renderPage(<ImportPreview {...importPreview('en')} status="ok" />);

        const [first] = screen.getAllByRole('checkbox', { name: /^Import “/ });
        fireEvent.click(first ?? document.body);
        fireEvent.change(screen.getByLabelText('Functional dependencies'), { target: { value: '3' } });
        fireEvent.change(screen.getByLabelText('Normalization'), { target: { value: '' } });
        press('Import all of these');
        press('Leave all of these out');

        expect(put.mock.calls).toEqual([
            ['/question-imports/7/items', { ids: [1], isWanted: false }, inPlace],
            ['/question-imports/7/categories/2', { categoryId: 3 }, inPlace],
            ['/question-imports/7/categories/1', { categoryId: null }, inPlace],
            ['/question-imports/7/items', { status: 'ok', isWanted: true }, inPlace],
            ['/question-imports/7/items', { status: 'ok', isWanted: false }, inPlace],
        ]);
    });

    it('shows a choice before the server answers', () => {
        const page = importPreview('en');
        const changed = withChoice(page, 1, false);

        expect(changed.wanted).toBe(43);
        expect(changed.items.map(({ isWanted }) => isWanted)).toEqual([false, true, false, false, false]);
        expect(withChoice({ ...page, ...changed }, 1, true)).toEqual({ items: page.items, wanted: 44 });
    });

    it('filters by status through the address', async () => {
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(<ImportCheck />);

        press('Not supported (12)');
        press('All');

        expect(visit.mock.calls.map(([url]) => url)).toEqual(['/question-imports/7?status=unsupported', '/question-imports/7']);
    });

    it('imports as drafts when asked', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<ImportCheck />);

        fireEvent.click(screen.getByRole('checkbox', { name: /Import as drafts/ }));
        press('Import 44 questions');

        expect(post).toHaveBeenCalledWith('/question-imports/7/confirm', { asDrafts: true }, expect.anything());
    });

    it('has nothing to import when nothing is chosen', async () => {
        await renderPage(<ImportPreview {...importPreview('en')} items={[]} wanted={0} />, { props: { errors: { import: 'Choose at least one question.' } } });

        expect(screen.getByRole('alert').textContent).toContain('Choose at least one question.');
        expect(screen.getByText('No questions with this status')).toBeTruthy();
        expect(screen.queryByRole('button', { name: /^Import \d/ })).toBeNull();
    });

    it('can be dropped after a question', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<ImportCheck />);

        press('Drop this import');
        const buttons = screen.getAllByRole('button', { name: 'Drop this import', hidden: true });
        fireEvent.click(buttons.at(-1) ?? document.body);

        expect(remove).toHaveBeenCalledWith('/question-imports/7');
    });
});

describe('the other steps', () => {
    it('waits while the server works', async () => {
        await show({ status: 'parsing', counts: {} });
        expect(document.body.textContent).toContain('Reading questions-CS301-top-20261224.xml');
    });

    it('waits while the questions are written', async () => {
        await show({ status: 'committing' });
        expect(document.body.textContent).toContain('Importing the questions');
    });

    it('lets the teacher pick the letters', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        await renderPage(<ImportLetters />);

        press('Use this text: Arabic (Windows)');
        expect(put).toHaveBeenCalledWith('/question-imports/7/encoding', { encoding: 'windows-1256' });
    });

    it('says why a file failed and how to go on', async () => {
        await show({ status: 'failed', failure: 'invalid_xml', failureDetail: '812', counts: {} });

        expect(screen.getByRole('alert').textContent).toContain('damaged or incomplete at line 812');
        expect(screen.getByRole('link', { name: 'Choose another file' })).toBeTruthy();
    });

    it('says when writing failed and lets the teacher try again', async () => {
        await show({ failure: 'not_written', counts: { ok: 44 } });

        expect(screen.getByRole('alert').textContent).toContain('no question was imported');
        expect(screen.getByRole('button', { name: 'Import 44 questions' })).toBeTruthy();
    });

    it('undoes after a question', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<ImportDone />);
        expect(screen.getByText('44 questions are in the bank')).toBeTruthy();
        expect(screen.queryByRole('checkbox', { name: /^Import “/ })).toBeNull();

        press('Undo the import');
        const buttons = screen.getAllByRole('button', { name: 'Undo the import', hidden: true });
        fireEvent.click(buttons.at(-1) ?? document.body);

        expect(post).toHaveBeenCalledWith('/question-imports/7/undo');
    });

    it('says what stayed after undoing', async () => {
        await show({ status: 'undone', counts: { undone: 40, kept: 4 } });
        expect(document.body.textContent).toContain('40 questions were taken out again');
        expect(document.body.textContent).toContain('4 questions stayed');
    });
});
