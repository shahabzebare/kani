import { act, fireEvent, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { locales } from '@/i18n';

import { router } from '../../../../resources/gallery/inertia';
import * as pages from '../../../../resources/gallery/pages/StudentSystem';
import { renderPage } from '../../../../tests/js/render';
import Connection from '../../resources/js/pages/Connection';
import Overview from '../../resources/js/pages/Overview';
import Problems from '../../resources/js/pages/Problems';

const { SyncConnection, SyncOverview, SyncProblems, SyncRun } = pages;

afterEach(() => {
    vi.restoreAllMocks();
    vi.useRealTimers();
});

const press = (name: string, index = 0): void => {
    const button = screen.getAllByRole('button', { name })[index];

    if (button !== undefined) {
        fireEvent.click(button);
    }
};

const pageOf = { page: 1, perPage: 50, total: 0 };

describe('every page', () => {
    const all = Object.entries(pages).flatMap(([name, Page]) => locales.map((locale) => ({ name, Page, locale })));

    it.each(all)('$name has all its texts in $locale', async ({ Page, locale }) => {
        const { container } = await renderPage(<Page />, { locale });

        expect(container.textContent).not.toMatch(/sis\.[a-z]|undefined|:[a-z]+\b/);
    });
});

describe('the overview', () => {
    it('starts a sync and pauses', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        await renderPage(<SyncOverview />);

        press('Sync now');
        press('Pause');

        expect(post).toHaveBeenCalledWith('/admin/student-system/runs', {}, expect.anything());
        expect(put).toHaveBeenCalledWith('/admin/student-system/paused', { paused: true }, expect.anything());
    });

    it('looks again while a sync runs, and says when syncs fail', async () => {
        vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval'] });
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(
            <Overview
                connection={{ system: 'Sample', isPaused: false, lastSuccessAt: null, failures: 3, termCount: 0 }}
                nightlyAt="02:00"
                isActive
                heldRunId={null}
                problemCount={0}
                runs={[]}
                pages={pageOf}
                canConfigure={false}
            />,
        );

        expect(screen.getByText('The last 3 syncs failed')).toBeDefined();
        expect(screen.getByRole<HTMLButtonElement>('button', { name: 'Sync now' }).disabled).toBe(true);
        expect(screen.queryByRole('link', { name: 'Connection' })).toBeNull();

        act(() => {
            vi.advanceTimersByTime(5000);
        });
        expect(visit).toHaveBeenCalledTimes(1);
    });
});

describe('a sync', () => {
    it('asks before it removes access', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<SyncRun />);

        press('Remove access');
        expect(screen.getByText('Remove access for 83 people?')).toBeDefined();
        expect(post).not.toHaveBeenCalled();

        press('Remove access', 1);
        expect(post).toHaveBeenCalledWith('/admin/student-system/runs/42/removals', {}, expect.anything());
    });

    it('keeps everyone, and filters the changes', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(<SyncRun />);

        press('Keep everyone');
        press('People');

        expect(remove).toHaveBeenCalledWith('/admin/student-system/runs/42/removals', expect.anything());
        expect(visit).toHaveBeenCalledWith('/admin/student-system/runs/42?entity=user', expect.anything());
    });
});

describe('the problems', () => {
    it('explains each in words and can ignore it', async () => {
        const put = vi.spyOn(router, 'put').mockReturnValue(undefined);
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(<SyncProblems />);

        expect(screen.getByText('Staff manage this account, so it was not changed: Name · Unit')).toBeDefined();
        press('Ignore');
        press('Ignored');
        fireEvent.change(screen.getByLabelText('Kind of problem'), { target: { value: 'email_taken' } });

        expect(put).toHaveBeenCalledWith('/admin/student-system/problems/1', { ignored: true }, expect.anything());
        expect(visit).toHaveBeenCalledWith('/admin/student-system/problems?ignored=1', expect.anything());
        expect(visit).toHaveBeenCalledWith('/admin/student-system/problems?code=email_taken', expect.anything());
    });

    it('says when there are none', async () => {
        await renderPage(<Problems problems={[]} pages={pageOf} filter={{ code: null, ignored: false }} codes={[]} canConfigure={false} />);

        expect(screen.getByText('No problems')).toBeDefined();
    });
});

describe('the connection', () => {
    it('never shows the key and sends a new one', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<SyncConnection />);

        const key = screen.getByLabelText<HTMLInputElement>('Key');
        expect(key.value).toBe('');
        fireEvent.change(key, { target: { value: 'new key' } });
        press('Test and save');

        expect(post).toHaveBeenCalledWith(
            '/admin/student-system/connection',
            { driver: 'sample', baseUrl: 'https://students.example.edu', apiKey: 'new key' },
            expect.anything(),
        );
    });

    it('chooses terms and rules', async () => {
        const post = vi.spyOn(router, 'post').mockReturnValue(undefined);
        await renderPage(<SyncConnection />);

        fireEvent.click(screen.getByLabelText(/2025-2/));
        fireEvent.click(screen.getByLabelText(/Close accounts/));
        press('Save');

        expect(post).toHaveBeenCalledWith('/admin/student-system/options', { termCodes: ['2026-1', '2025-2'], updatesTitles: true, closesMissing: true }, expect.anything());
    });

    it('says when no connector is installed', async () => {
        await renderPage(<Connection systems={[]} connection={null} />);

        expect(screen.getByText('No connector installed')).toBeDefined();
        expect(screen.queryByLabelText('Key')).toBeNull();
    });
});
