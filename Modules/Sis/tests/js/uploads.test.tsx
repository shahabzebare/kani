import { act, fireEvent, screen, within } from '@testing-library/react';
import type { ComponentProps } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { locales } from '@/i18n';

import { router } from '../../../../resources/gallery/inertia';
import * as pages from '../../../../resources/gallery/pages/UserUpload';
import { renderPage } from '../../../../tests/js/render';
import en from '../../lang/en.json';
import Upload from '../../resources/js/pages/Upload';

const { UploadCheck, UploadChooseColumns, UploadChooseLetters, UploadDone } = pages;

afterEach(() => {
    vi.restoreAllMocks();
    vi.useRealTimers();
});

const press = (name: string | RegExp): void => {
    fireEvent.click(screen.getByRole('button', { name }));
};

const empty: ComponentProps<typeof Upload> = {
    upload: {
        id: 3,
        fileName: 'people.csv',
        uploadedBy: null,
        status: 'ready',
        samples: [],
        failure: null,
        failureDetail: null,
        createdAt: '2026-12-20T10:00:00+03:00',
        expiresAt: '2026-12-27T10:00:00+03:00',
    },
    isOwn: true,
    columns: [],
    options: { unitId: null, studentDigits: null, staffDigits: null },
    likelyDigits: { studentDigits: null, staffDigits: null },
    units: [],
    counts: {},
    warnings: 0,
    show: null,
    rows: [],
    pages: { page: 1, perPage: 50, total: 0 },
    activateUrl: null,
};

describe('every page', () => {
    const all = Object.entries(pages).flatMap(([name, Page]) => locales.map((locale) => ({ name, Page, locale })));

    it.each(all)('$name has all its texts in $locale', async ({ Page, locale }) => {
        const { container } = await renderPage(<Page />, { locale });

        expect(container.textContent).not.toMatch(/sis\.[a-z]|undefined|:[a-z]+\b/);
    });

    it('has a sentence for every note', async () => {
        const codes = Object.keys(en).filter((key) => key.startsWith('sis.upload.note.'));

        expect(codes).toHaveLength(31);
    });
});

describe('the check of a file', () => {
    it('saves only after the rows with problems are left out on purpose', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<UploadCheck />);

        fireEvent.click(screen.getByLabelText('Leave out 3 rows with a problem'));
        press('Save 1,181 accounts');
        expect(post).toHaveBeenLastCalledWith('/admin/user-uploads/12/confirm', { updates: true, leavesOutProblems: true }, expect.anything());

        fireEvent.click(screen.getByLabelText('Also save the changes to 1 person who is in Kani already'));
        press('Save 1,180 accounts');
        expect(post).toHaveBeenLastCalledWith('/admin/user-uploads/12/confirm', { updates: false, leavesOutProblems: true }, expect.anything());
    });

    it('explains the rows', async () => {
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(<UploadCheck />);

        expect(screen.getByText('Kani keeps what it has for Email · Phone. People can change that themselves.')).toBeDefined();
        expect(screen.getByText('This account is Archived, and stays that way.')).toBeDefined();
        expect(screen.getByRole('link', { name: 'Download these rows' }).getAttribute('href')).toBe('/admin/user-uploads/12/problems');

        fireEvent.click(screen.getByRole('button', { name: 'Problem (3)' }));
        expect(visit).toHaveBeenCalledWith('/admin/user-uploads/12?show=error', expect.anything());
    });

    it('puts lost zeros back with one press', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        await renderPage(<UploadCheck />);

        press('Add zeros up to 8 digits');

        expect(put).toHaveBeenCalledWith('/admin/user-uploads/12/columns', {
            unitId: 1,
            studentDigits: 8,
            staffDigits: null,
            fields: ['student_number', 'full_name', 'unit', null, null],
        });
    });

    it('offers no choices to other people', async () => {
        await renderPage(<Upload {...empty} isOwn={false} counts={{ create: 2 }} />);

        expect(screen.getByText('Only the person who uploaded this file can save it.')).toBeDefined();
        expect(screen.queryByRole('button', { name: /Save|Delete/ })).toBeNull();
    });

    it('says when there is nothing to save, and when saving stopped', async () => {
        await renderPage(<Upload {...empty} upload={{ ...empty.upload, failure: 'not_finished' }} counts={{ unchanged: 4, created: 1 }} />);

        expect(screen.getByText('There is nothing to save')).toBeDefined();
        expect(screen.getByText('Not everything is saved')).toBeDefined();
        expect(screen.queryByRole('button', { name: 'Change how the file is read' })).toBeNull();
    });
});

describe('the steps', () => {
    it('chooses the letters', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        await renderPage(<UploadChooseLetters />);

        press('Use this text: Arabic (Windows)');

        expect(put).toHaveBeenCalledWith('/admin/user-uploads/12/encoding', { encoding: 'windows-1256' });
    });

    it('asks for the length of numbers once a column holds them, and never takes passwords', async () => {
        await renderPage(<UploadChooseColumns />);

        expect(screen.queryByLabelText('Digits in a student number')).toBeNull();
        fireEvent.change(screen.getByLabelText('رقم الطالب'), { target: { value: 'student_number' } });
        fireEvent.change(screen.getByLabelText('Digits in a student number'), { target: { value: '8' } });

        expect(screen.getByLabelText<HTMLInputElement>('Digits in a student number').value).toBe('8');
        expect(screen.getByLabelText<HTMLSelectElement>('كلمة المرور').disabled).toBe(true);
        expect(screen.getByLabelText('Column 5')).toBeDefined();
    });

    it('looks again while the file is checked', async () => {
        vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval'] });
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(<Upload {...empty} upload={{ ...empty.upload, status: 'reading' }} />);

        expect(screen.getByText('Checking people.csv')).toBeDefined();
        act(() => {
            vi.advanceTimersByTime(5000);
        });
        expect(visit).toHaveBeenCalledTimes(1);
    });

    it('waits while accounts are saved', async () => {
        await renderPage(<Upload {...empty} upload={{ ...empty.upload, status: 'saving' }} />);

        expect(screen.getByText('Saving the accounts')).toBeDefined();
    });

    it('says why a file is no use', async () => {
        await renderPage(<Upload {...empty} upload={{ ...empty.upload, status: 'failed', failure: 'too_many_rows', failureDetail: '20000' }} />);

        expect(screen.getByText('It has more than 20000 rows. Split it into smaller files.')).toBeDefined();
        expect(screen.getByRole('link', { name: 'Upload another file' })).toBeDefined();
    });

    it('goes on to the activation, and deletes', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<UploadDone />);

        expect(screen.getByRole('link', { name: 'Activate the new accounts' }).getAttribute('href')).toContain('admin/activations/create?group=upload&groupId=12');

        press('Delete this upload');
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Delete this upload' }));
        expect(remove).toHaveBeenCalledWith('/admin/user-uploads/12');
    });
});
