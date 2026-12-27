import { fireEvent, screen, within } from '@testing-library/react';
import type { ComponentProps } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { locales } from '@/i18n';

import { router } from '../../../../resources/gallery/inertia';
import * as pages from '../../../../resources/gallery/pages/Reports';
import { renderPage } from '../../../../tests/js/render';
import CourseGrades from '../../resources/js/pages/CourseGrades';
import CourseInactive from '../../resources/js/pages/CourseInactive';
import CourseMissing from '../../resources/js/pages/CourseMissing';
import UnitGrades from '../../resources/js/pages/UnitGrades';
import UnitInactive from '../../resources/js/pages/UnitInactive';
import UnitMissing from '../../resources/js/pages/UnitMissing';

const { InactiveInCourse, InactiveInUnit, MarksOfCourse, MarksOfUnit, MissingInCourse, MissingInUnit } = pages;
const inCourse = {
    course: { id: 7, code: 'CS 301', title: 'Databases', url: '/courses/7', isVisible: true, isArchived: false, tabs: [] },
    reports: [{ kind: 'missing', url: '/courses/7/reports/missing' }],
    canExport: false,
} as const;
const inUnit = { reports: [], units: [{ id: 2, name: 'Science', depth: 1 }], unit: 2 } as const;
const nobody = { rows: [], pages: { page: 1, perPage: 50, total: 0 } } as const;
const many = { page: 2, perPage: 50, total: 120 } as const;
const zana = { id: 4, name: 'Zana', studentNumber: null, url: null } as const;

const visited = (): string[] => {
    const visit = vi.spyOn(router, 'visit').mockReturnValue(undefined);
    const addresses: string[] = [];
    visit.mockImplementation((address) => {
        addresses.push(address);
    });

    return addresses;
};
const choose = (label: string, value: string): void => {
    fireEvent.change(screen.getByRole('combobox', { name: label }), { target: { value } });
};
const exportLink = (): string | null | undefined => screen.queryByRole('link', { name: 'Export to Excel' })?.getAttribute('href');

afterEach(() => {
    vi.restoreAllMocks();
});

describe('every page', () => {
    const all = Object.entries(pages).flatMap(([name, Page]) => locales.map((locale) => ({ name, Page, locale })));

    it.each(all)('$name has one main heading and all its texts in $locale', async ({ Page, locale }) => {
        const { container } = await renderPage(<Page />, { locale });

        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(container.textContent).not.toMatch(/reports\.[a-z]|undefined|NaN|Infinity|:[a-z]+\b/);
    });
});

describe('work not handed in', () => {
    const page: ComponentProps<typeof CourseMissing> = { ...inCourse, ...nobody, activities: [{ id: 3, title: 'Midterm', dueAt: '2026-12-10T23:59:00+03:00', missing: 2 }], item: 3, students: 60, workUrl: '/quizzes/3/results' };

    it('names the work that each student misses, and how far it is', async () => {
        await renderPage(<MissingInCourse />);
        const [, first] = within(screen.getByRole('table')).getAllByRole('row');

        expect(first?.textContent).toContain('Assignment 3: Subnetting');
        expect(first?.textContent).toContain('Quiz 4: Normalization Started');
        expect(screen.getByText('3 of 48')).toBeDefined();
        expect(screen.getByText(/A saved draft and work that you returned count as not handed in/u)).toBeDefined();
        expect(exportLink()).toBe('/courses/1/reports/missing/export');
    });

    it('goes to one activity, and from there to its work', async () => {
        const addresses = visited();
        await renderPage(<CourseMissing {...page} rows={[{ person: zana, items: [] }]} pages={many} />);
        choose('Activity', '');
        choose('Activity', '3');

        expect(addresses).toEqual(['/courses/7/reports/missing', '/courses/7/reports/missing?item=3']);
        expect(screen.getByRole('link', { name: 'Open its results' }).getAttribute('href')).toBe('#quizzes/3/results');
        expect(screen.getByRole('link', { name: '3' }).getAttribute('href')).toBe('#courses/7/reports/missing?item=3&page=3');
        expect(screen.queryByText('Student number')).toBeNull();
        expect(exportLink()).toBeUndefined();
    });

    it('says so when nothing is missing', async () => {
        await renderPage(<CourseMissing {...page} />);

        expect(screen.getByText('Nothing is missing')).toBeDefined();
    });
});

describe('the grades', () => {
    const page: ComponentProps<typeof CourseGrades> = {
        ...inCourse,
        ...nobody,
        canExport: true,
        filter: { column: 9, total: 'so_far', band: 0 },
        columns: [{ id: 9, title: 'Exam' }],
        isUpdating: true,
        spread: { students: 60, marked: 0, average: null, median: null, lowest: null, highest: null, passed: null },
        bands: [
            { label: 'Good', from: '50', count: 1 },
            { label: 'Fail', from: '0', count: 0 },
        ],
    };

    it('writes the number and share next to each bar', async () => {
        await renderPage(<MarksOfCourse />);
        const bars = within(screen.getByRole('region', { name: 'Students by grade' })).getAllByRole('listitem');

        expect(bars).toHaveLength(6);
        expect(bars[2]?.textContent).toBe('Goodfrom 70%14 (30%)');
        expect(screen.getByRole('region', { name: 'At a glance' }).textContent).toContain('72.8%');
    });

    it('chooses a total, a column and a letter', async () => {
        const addresses = visited();
        await renderPage(<CourseGrades {...page} spread={{ ...page.spread, marked: 1 }} pages={many} />);
        choose('Marks', 'final');
        choose('Marks', 'so_far');
        choose('Marks', '9');
        choose('Grade', '');

        expect(addresses).toEqual(['?total=final', '', '?column=9', '?column=9'].map((query) => `/courses/7/reports/grades${query}`));
        expect(screen.getByRole('option', { name: 'Fail (0)' })).toHaveProperty('disabled', true);
        expect(screen.getByRole('link', { name: '1' }).getAttribute('href')).toBe('#courses/7/reports/grades?column=9&band=0');
        expect(exportLink()).toBe('/courses/7/reports/grades/export?column=9&band=0');
    });

    it('waits for the first marks', async () => {
        await renderPage(<CourseGrades {...page} />);

        expect(screen.getByText('No marks yet')).toBeDefined();
        expect(screen.getByText(/Totals are being updated/u)).toBeDefined();
    });

    it('keeps the final total in the addresses', async () => {
        await renderPage(<CourseGrades {...page} filter={{ column: null, total: 'final', band: null }} />);

        expect(exportLink()).toBe('/courses/7/reports/grades/export?total=final');
    });
});

describe('inactive students', () => {
    const page = { ...inCourse, ...nobody, days: 30, students: 60, isOver: false };

    it('explains what inactive means', async () => {
        await renderPage(<InactiveInCourse />);

        expect(screen.getByText(/Students who for 14 days didn't open the course page/u)).toBeDefined();
        expect(screen.getByText('Never')).toBeDefined();
    });

    it('changes the number of days', async () => {
        const addresses = visited();
        await renderPage(<CourseInactive {...page} canExport rows={[{ person: zana, lastActiveAt: null }]} pages={many} />);
        choose('Away for', '7');

        expect(addresses).toEqual(['/courses/7/reports/inactive?days=7']);
        expect(screen.getByRole('link', { name: '3' }).getAttribute('href')).toBe('#courses/7/reports/inactive?days=30&page=3');
        expect(exportLink()).toBe('/courses/7/reports/inactive/export?days=30');
    });

    it('has good news, and nothing to say about a course that is over', async () => {
        const { unmount } = await renderPage(<CourseInactive {...page} />);
        expect(screen.getByText('Everyone is active')).toBeDefined();
        unmount();

        await renderPage(<CourseInactive {...page} isOver canExport />);
        expect(screen.getByText('This course is over')).toBeDefined();
        expect(exportLink()).toBeUndefined();
    });
});

describe('reports over many courses', () => {
    const terms = [{ id: 5, name: 'Autumn' }];
    const calculatedAt = '2026-12-20T09:00:00+03:00';

    it('leads to the same report about the course', async () => {
        await renderPage(<MissingInUnit />);
        const row = within(screen.getByRole('table')).getAllByRole('row')[1];

        expect(row?.textContent).toContain('214 of 598 (36%)');
        expect(screen.getByRole('link', { name: 'Linear Algebra' }).getAttribute('href')).toBe('#courses/1/reports/missing');
        expect(screen.getByText(/Calculated Sun 20 Dec, 09:00/u)).toBeDefined();
    });

    it('switches between the reports', async () => {
        const addresses = visited();
        await renderPage(<MarksOfUnit />);
        fireEvent.click(screen.getByRole('button', { name: 'Inactive students' }));

        expect(addresses).toEqual(['/admin/reports/inactive']);
    });

    it('shows an account only where there is one to open', async () => {
        await renderPage(<InactiveInUnit />);

        expect(screen.getByRole('link', { name: 'Zana Ahmed' }).getAttribute('href')).toBe('#user');
        expect(screen.queryByRole('link', { name: 'Lana Yousif' })).toBeNull();
    });

    it('filters missing work by unit and term', async () => {
        const addresses = visited();
        await renderPage(<UnitMissing {...inUnit} {...nobody} terms={terms} term={5} calculatedAt={calculatedAt} pages={many} />);
        choose('College or department', '');
        choose('Term', '0');

        expect(addresses).toEqual(['/admin/reports/missing?term=5', '/admin/reports/missing?unit=2&term=0']);
        expect(screen.getByText('No courses to show')).toBeDefined();
        expect(screen.getByRole('link', { name: '3' }).getAttribute('href')).toBe('#admin/reports/missing?unit=2&term=5&page=3');
        expect(exportLink()).toBe('/admin/reports/missing/export?unit=2&term=5');
    });

    it('filters grades by unit, term and total', async () => {
        const addresses = visited();
        await renderPage(<UnitGrades {...inUnit} {...nobody} terms={terms} term={5} total="so_far" calculatedAt={calculatedAt} pages={many} />);
        choose('College or department', '2');
        choose('Term', '0');
        choose('Marks', 'final');

        expect(addresses).toEqual(['unit=2&term=5&total=so_far', 'unit=2&term=0&total=so_far', 'unit=2&term=5&total=final'].map((query) => `/admin/reports/grades?${query}`));
        expect(screen.getByRole('link', { name: '3' }).getAttribute('href')).toBe('#admin/reports/grades?unit=2&term=5&total=so_far&page=3');
    });

    it('filters inactive students by unit and days', async () => {
        const addresses = visited();
        await renderPage(<UnitInactive {...inUnit} rows={[{ person: zana, lastActiveAt: null, courses: 1 }]} pages={many} days={14} />);
        choose('College or department', '');
        choose('Away for', '60');

        expect(addresses).toEqual(['/admin/reports/inactive?days=14', '/admin/reports/inactive?unit=2&days=60']);
        expect(screen.getByRole('link', { name: '3' }).getAttribute('href')).toBe('#admin/reports/inactive?unit=2&days=14&page=3');
    });

    it('is glad when nobody is away', async () => {
        await renderPage(<UnitInactive {...inUnit} {...nobody} days={14} />);

        expect(screen.getByText('Everyone is active')).toBeDefined();
    });
});
