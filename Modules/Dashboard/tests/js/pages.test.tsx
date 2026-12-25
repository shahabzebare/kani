import { fireEvent, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { locales } from '@/i18n';

import { router } from '../../../../resources/gallery/inertia';
import * as pages from '../../../../resources/gallery/pages/Dashboard';
import { renderPage } from '../../../../tests/js/render';
import Deadlines from '../../resources/js/pages/Deadlines';
import Home from '../../resources/js/pages/Home';

const { AdminHome, Dashboard, EveryDeadline, TeacherHome } = pages;
const card = (name: string): HTMLElement => screen.getByRole('region', { name });
const noNavigation = { navigation: { primary: [], sections: [] } };
const empty = {
    now: '2026-12-20T09:00:00+03:00',
    term: null,
    courses: [],
    courseCount: 0,
    isStudent: false,
    isTeacher: false,
    toDo: [],
    expected: [],
    toGrade: [],
    toGradeCount: 0,
    urgent: null,
    announcements: [],
    attention: [],
} as const;

afterEach(() => {
    vi.restoreAllMocks();
});

describe('every page', () => {
    const all = Object.entries(pages).flatMap(([name, Page]) => locales.map((locale) => ({ name, Page, locale })));

    it.each(all)('$name has one main heading and all its texts in $locale', async ({ Page, locale }) => {
        const { container } = await renderPage(<Page />, { locale });

        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(container.textContent).not.toMatch(/dashboard\.[a-z]|undefined|NaN|:[a-z]+\b/);
    });
});

describe('the home page', () => {
    it('greets the student and names the day, the term and its week', async () => {
        await renderPage(<Dashboard />);

        expect(screen.getByRole('heading', { level: 1 }).textContent).toBe('Good morning, Avin');
        expect(screen.getByText('Sunday 20 Dec 2026 · Autumn 2026, week 12')).toBeDefined();
    });

    it.each([
        ['03:59', 'Good evening'],
        ['04:00', 'Good morning'],
        ['12:00', 'Good afternoon'],
        ['18:00', 'Good evening'],
    ])('at %s it says %s', async (time, greeting) => {
        await renderPage(<Home {...empty} now={`2026-12-20T${time}:00+03:00`} term={{ name: 'Autumn', week: null }} />);

        expect(screen.getByRole('heading', { level: 1 }).textContent).toBe(`${greeting}, Avin`);
        expect(screen.getByText('Sunday 20 Dec 2026 · Autumn')).toBeDefined();
    });

    it('says overdue in words, and until when late work is taken', async () => {
        await renderPage(<Dashboard />);
        const [first, second] = within(card('Due soon')).getAllByRole('link').slice(1);

        expect(first?.textContent).toContain('Overdue');
        expect(first?.textContent).toContain('Was due 23:59 · Late work accepted until Fri 25 Dec, 23:59');
        expect(second?.textContent).toContain('Opens 10:00');
        expect(second?.textContent).not.toContain('Overdue');
    });

    it.each(['classic', 'modern'] as const)('shows the next step of each course in the %s style', async (style) => {
        await renderPage(<Dashboard />, { props: { appearance: { style, theme: 'light', updateUrl: null } } });
        const links = within(card('My courses')).getAllByRole('link').slice(1);

        expect(links).toHaveLength(5);
        expect(links[0]?.textContent).toContain('Overdue');
        expect(links[1]?.textContent).toContain('Quiz 4: Normalization · Tue 22 Dec, 10:00');
    });

    it('puts an urgent announcement on top and marks what is new', async () => {
        await renderPage(<Dashboard />);

        expect(screen.getByRole('link', { name: 'Read the announcement' })).toBeDefined();
        expect(within(card('Announcements')).getAllByText('New')).toHaveLength(1);
    });

    it('shows a teacher the work to grade and what students hand in', async () => {
        await renderPage(<TeacherHome />);
        const toGrade = card('To grade');

        expect(toGrade.textContent).toContain('32');
        expect(within(toGrade).getAllByRole('link')[0]?.textContent).toContain('Waiting since 14 Dec 202631 to grade');
        expect(card('Due in my courses').textContent).toContain('Due 23:59 · 12 of 48 handed in');
        expect(card('Due in my courses').textContent).toContain('Hidden from students');
        expect(screen.queryByRole('region', { name: 'Due soon' })).toBeNull();
    });

    it('shows those who run the site what waits for them, and where to go', async () => {
        await renderPage(<AdminHome />);

        expect(screen.getByText('Student system: 3')).toBeDefined();
        expect(within(card('Administration')).getAllByRole('link').length).toBeGreaterThan(3);
        expect(screen.queryByText('You are not enrolled in any courses yet')).toBeNull();
    });

    it('tells a new student that courses come later', async () => {
        await renderPage(<Home {...empty} />, { props: noNavigation });

        expect(screen.getByText('You are not enrolled in any courses yet')).toBeDefined();
        expect(screen.getByText('No announcements yet.')).toBeDefined();
    });

    it('says so when nothing is due or to grade', async () => {
        await renderPage(<Home {...empty} courseCount={1} isStudent isTeacher />, { props: noNavigation });

        expect(screen.getByText('Nothing due in the next 30 days.')).toBeDefined();
        expect(screen.getByText('Nothing due in the next 14 days.')).toBeDefined();
        expect(screen.getByText('No work is waiting for a grade.')).toBeDefined();
    });
});

describe('the deadlines page', () => {
    const page = { now: empty.now, rows: [], counts: { overdue: 0, week: 0, month: 0 }, pages: { page: 1, perPage: 25, total: 0 } };
    const row = { key: 'quiz-1', courseCode: 'CS 301', title: 'Midterm', url: '/quizzes/1', at: '2026-12-19T10:00:00+03:00', moment: 'closes', lateUntil: null, isExtended: false, status: 'missed', submitted: null, students: null, isVisible: true } as const;

    it('groups the dates and counts them', async () => {
        await renderPage(<EveryDeadline />);

        expect(screen.getAllByRole('heading', { level: 2 }).map((heading) => heading.textContent)).toEqual(['Overdue', 'Next 7 days', 'Later']);
        expect(screen.getByRole('button', { name: 'Overdue · 1' })).toBeDefined();
        expect(screen.getByRole('button', { name: 'All' }).getAttribute('aria-pressed')).toBe('true');
    });

    it('opens another view under its own address', async () => {
        const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
        await renderPage(<Deadlines {...page} view="overdue" />);

        expect(screen.getByText('Nothing is overdue')).toBeDefined();
        fireEvent.click(screen.getByRole('button', { name: 'Past' }));
        fireEvent.click(screen.getByRole('button', { name: 'All' }));

        expect(visit.mock.calls.map(([address]) => address)).toEqual(['/deadlines?view=past', '/deadlines']);
    });

    it('shows what is over, with the way to older pages', async () => {
        const running = { ...row, key: 'quiz-2', status: 'in_progress', moment: 'opens' } as const;
        const extended = { ...row, key: 'quiz-3', isExtended: true };
        await renderPage(<Deadlines {...page} view="past" rows={[row, running, extended]} pages={{ page: 1, perPage: 25, total: 60 }} />);

        expect(screen.getByRole('region', { name: 'Past' }).textContent).toContain('MidtermMissing');
        expect(screen.getByRole('region', { name: 'Past' }).textContent).toContain('Closed 10:00');
        expect(screen.getByRole('region', { name: 'Past' }).textContent).toContain('In progress');
        expect(screen.getByRole('region', { name: 'Past' }).textContent).toContain('Extended');
        expect(screen.getByRole('link', { name: '2' }).getAttribute('href')).toBe('#deadlines?view=past&page=2');
    });
});
