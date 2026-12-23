import { act, fireEvent, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { AppShell } from '@/shell/AppShell';
import { AISuggestion, ConfirmDialog, FileDrop, Menu, QuizQuestion, QuizTimer, StatusBadge, Tabs, TextField } from '@/ui';

import { Components } from '../../resources/gallery/pages/Components';
import { Course } from '../../resources/gallery/pages/Courses';
import { Dashboard } from '../../resources/gallery/pages/Dashboard';
import { Grades } from '../../resources/gallery/pages/Grades';
import { Quiz } from '../../resources/gallery/pages/Quiz';
import { renderPage } from './render';

afterEach(() => {
    vi.useRealTimers();
});

describe('components', () => {
    it('ties an error to its field', async () => {
        await renderPage(<TextField label="Email" hint="University address" error="Enter your email." />);
        const input = screen.getByLabelText('Email');

        expect(input.getAttribute('aria-invalid')).toBe('true');
        expect(input.getAttribute('aria-describedby')?.split(' ').map((id) => document.querySelector(`#${CSS.escape(id)}`)?.textContent).join(' ')).toContain('Enter your email.');
    });

    it('says a status in words', async () => {
        await renderPage(<StatusBadge status="overdue" />);

        expect(screen.getByText('Overdue')).toBeDefined();
    });

    it('confirms, and closes on Escape', async () => {
        const onClose = vi.fn<() => void>();
        const onConfirm = vi.fn<() => void>();
        await renderPage(<ConfirmDialog open title="Submit your quiz?" confirmLabel="Submit quiz" onClose={onClose} onConfirm={onConfirm} />);
        const dialog = screen.getByRole('dialog', { name: 'Submit your quiz?' });

        fireEvent.click(within(dialog).getByRole('button', { name: 'Submit quiz' }));
        fireEvent(dialog, new Event('cancel', { cancelable: true }));
        fireEvent.click(dialog);

        expect(onConfirm).toHaveBeenCalledOnce();
        expect(onClose).toHaveBeenCalledOnce();
    });

    it('moves through a menu with the keyboard and gives focus back', async () => {
        await renderPage(
            <Menu
                label="Quiz 4"
                items={[
                    { key: 'edit', label: 'Edit', onSelect: vi.fn<() => void>() },
                    { key: 'delete', label: 'Delete', danger: true, onSelect: vi.fn<() => void>() },
                ]}
            />,
        );
        const trigger = screen.getByRole('button', { name: 'Quiz 4' });

        fireEvent.click(trigger);
        expect(document.activeElement?.textContent).toBe('Edit');
        fireEvent.keyDown(screen.getByRole('menu'), { key: 'ArrowUp' });
        expect(document.activeElement?.textContent).toBe('Delete');
        fireEvent.keyDown(screen.getByRole('menu'), { key: 'Escape' });
        expect(screen.queryByRole('menu')).toBeNull();
        expect(document.activeElement).toBe(trigger);
    });

    it('moves tabs the way the page reads', async () => {
        await renderPage(
            <Tabs
                label="Course"
                items={[
                    { key: 'a', label: 'First', panel: 'one' },
                    { key: 'b', label: 'Second', panel: 'two' },
                    { key: 'c', label: 'Third', panel: 'three' },
                ]}
            />,
            { locale: 'ar' },
        );

        fireEvent.keyDown(screen.getByRole('tab', { name: 'First' }), { key: 'ArrowLeft' });
        expect(screen.getByRole('tab', { selected: true }).textContent).toBe('Second');
    });

    it('refuses files that are too big or of the wrong kind, and says why', async () => {
        const onFiles = vi.fn<(files: readonly File[]) => void>();
        const onReject = vi.fn<(message: string) => void>();
        const { container } = await renderPage(<FileDrop accept=".pdf" maxBytes={10} rule="PDF, up to 10 B" onFiles={onFiles} onReject={onReject} />);
        const input = container.querySelector('input[type="file"]');

        if (input === null) {
            throw new Error('The file input is missing.');
        }

        const choose = (file: File): void => {
            fireEvent.change(input, { target: { files: [file] } });
        };
        choose(new File(['x'.repeat(50)], 'big.pdf'));
        choose(new File(['x'], 'photo.png'));
        expect(onReject.mock.calls.map(([message]) => message)).toEqual([expect.stringContaining('big.pdf'), expect.stringContaining('photo.png')]);

        choose(new File(['x'], 'fine.pdf'));
        expect(onFiles).toHaveBeenCalledOnce();
    });

    it('saves nothing from the AI until a person accepts', async () => {
        const onAccept = vi.fn<() => void>();
        await renderPage(
            <AISuggestion basis="against the rubric" acceptLabel="Use this score" onAccept={onAccept} onDismiss={vi.fn<() => void>()}>
                Good work
            </AISuggestion>,
        );

        expect(onAccept).not.toHaveBeenCalled();
        fireEvent.click(screen.getByRole('button', { name: 'Use this score' }));
        expect(onAccept).toHaveBeenCalledOnce();
    });
});

describe('quiz', () => {
    it('warns, then ends once when time runs out', async () => {
        vi.useFakeTimers();
        const onWarning = vi.fn<(minutes: 5 | 1) => void>();
        const onExpire = vi.fn<() => void>();
        await renderPage(<QuizTimer deadline={302_000} serverNow={0} onWarning={onWarning} onExpire={onExpire} />);

        act(() => {
            vi.advanceTimersByTime(3000);
        });
        expect(onWarning.mock.calls).toEqual([[5]]);
        act(() => {
            vi.advanceTimersByTime(400_000);
        });
        expect(onWarning.mock.calls).toEqual([[5], [1]]);
        expect(onExpire).toHaveBeenCalledOnce();
    });

    it('keeps one answer, or several when the question allows', async () => {
        const onChange = vi.fn<(value: readonly string[]) => void>();
        await renderPage(
            <QuizQuestion
                multiple
                number={1}
                total={2}
                points={1}
                stem="Pick two"
                options={[
                    { value: 'a', label: 'Alpha' },
                    { value: 'b', label: 'Beta' },
                ]}
                value={['a']}
                onChange={onChange}
                flagged={false}
                onFlag={vi.fn<(flagged: boolean) => void>()}
            />,
        );

        fireEvent.click(screen.getByRole('checkbox', { name: /Beta/ }));
        expect(onChange).toHaveBeenCalledWith(['a', 'b']);
    });
});

describe('app shell', () => {
    it('changes style at once', async () => {
        const { container } = await renderPage(<AppShell>Page</AppShell>, { props: { appearance: { style: 'modern', theme: 'dark', updateUrl: null } } });

        expect(container.querySelector('.k-modern')).not.toBeNull();
        expect(document.documentElement.dataset['theme']).toBe('dark');
        expect(screen.getAllByRole('link', { current: 'page' }).length).toBeGreaterThan(0);
    });

    it('sets the direction of the page', async () => {
        await renderPage(<AppShell>Page</AppShell>, { locale: 'ckb' });

        expect(document.documentElement.dir).toBe('rtl');
        expect(document.documentElement.lang).toBe('ckb');
    });

    it('works before anyone signs in', async () => {
        await renderPage(<AppShell>Page</AppShell>, {
            props: { user: null, navigation: { primary: [], sections: [] }, notificationsUrl: null },
        });

        expect(screen.getByRole('main').textContent).toBe('Page');
        expect(screen.queryByRole('button', { name: /Account/ })).toBeNull();
    });

    it('opens search with Ctrl K and goes to the chosen page', async () => {
        await renderPage(<AppShell>Page</AppShell>);
        fireEvent.keyDown(globalThis.window, { key: 'k', ctrlKey: true });
        const box = await screen.findByRole('combobox');

        fireEvent.change(box, { target: { value: 'grades' } });
        fireEvent.keyDown(box, { key: 'Enter' });
        expect(location.hash).toBe('#grades');
        expect(screen.queryByRole('combobox')).toBeNull();
    });
});

describe('sample pages', () => {
    it.each([
        ['Dashboard', <Dashboard key="d" />],
        ['Course', <Course key="c" />],
        ['Quiz', <Quiz key="q" />],
        ['Grades', <Grades key="g" />],
        ['Components', <Components key="a" />],
    ])('%s has one main heading and no missing words', async (_name, page) => {
        const { container } = await renderPage(page, { locale: 'kmr-Arab' });

        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(container.textContent).not.toMatch(/(ui|status|calendar|courses)\.[a-z_]+/);
    });
});
