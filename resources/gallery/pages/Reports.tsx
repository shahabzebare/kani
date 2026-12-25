import type { ReactNode } from 'react';

import { useLocale, type Locale } from '@/i18n';

import type { CourseHeader } from '@/ui';

import type { Person, ReportLink } from '../../../Modules/Reports/resources/js/components/types';
import Busy from '../../../Modules/Reports/resources/js/pages/Busy';
import CourseGrades from '../../../Modules/Reports/resources/js/pages/CourseGrades';
import CourseInactive from '../../../Modules/Reports/resources/js/pages/CourseInactive';
import CourseMissing from '../../../Modules/Reports/resources/js/pages/CourseMissing';
import UnitGrades from '../../../Modules/Reports/resources/js/pages/UnitGrades';
import UnitInactive from '../../../Modules/Reports/resources/js/pages/UnitInactive';
import UnitMissing from '../../../Modules/Reports/resources/js/pages/UnitMissing';
import { today } from '../samples';
import { sample, type TextKey } from '../text';

const kinds = ['missing', 'grades', 'inactive'] as const;
const links = (path: string): readonly ReportLink[] => kinds.map((kind) => ({ kind, url: `${path}/reports/${kind}` }));
const onePage = (total: number): { readonly page: number; readonly perPage: number; readonly total: number } => ({ page: 1, perPage: 50, total });

function header(locale: Locale): CourseHeader {
    return {
        id: 1,
        code: 'CS 301',
        title: sample(locale, 'databases'),
        url: '/course',
        isVisible: true,
        isArchived: false,
        tabs: [
            { key: 'course', label: sample(locale, 'content'), url: '/course' },
            { key: 'members', label: sample(locale, 'participants'), url: '/members' },
            { key: 'grades', label: sample(locale, 'grades'), url: '/courses/1/grades' },
            { key: 'reports', label: sample(locale, 'reports'), url: '/courses/1/reports/missing' },
            { key: 'settings', label: sample(locale, 'courseSettings'), url: '/course-settings' },
        ],
    };
}

function person(locale: Locale, key: TextKey, id: number): Person {
    return { id, name: sample(locale, key), studentNumber: `S-2024-0${id}`, url: `/courses/1/grades/students/${id}` };
}

function inCourse(locale: Locale): Pick<Parameters<typeof CourseMissing>[0], 'course' | 'reports' | 'canExport'> {
    return { course: header(locale), reports: links('/courses/1'), canExport: true };
}

function inUnit(locale: Locale): Pick<Parameters<typeof UnitMissing>[0], 'reports' | 'units' | 'unit'> {
    return {
        reports: links('/admin'),
        units: [
            { id: 1, name: sample(locale, 'university'), depth: 0 },
            { id: 2, name: sample(locale, 'science'), depth: 1 },
            { id: 3, name: sample(locale, 'computing'), depth: 2 },
        ],
        unit: null,
    };
}

export function MissingInCourse(): ReactNode {
    const { locale } = useLocale();
    const s = (key: TextKey): string => sample(locale, key);

    return (
        <CourseMissing
            {...inCourse(locale)}
            activities={[
                { id: 1, title: s('assignment3'), dueAt: '2026-12-10T23:59:00+03:00', missing: 3 },
                { id: 2, title: s('quiz4'), dueAt: '2026-12-17T11:00:00+03:00', missing: 2 },
                { id: 3, title: s('essay'), dueAt: '2026-12-29T23:59:00+03:00', missing: 40 },
            ]}
            item={null}
            students={48}
            workUrl={null}
            rows={[
                { person: person(locale, 'zana', 104), items: [{ id: 1, title: s('assignment3'), state: 'nothing' }, { id: 2, title: s('quiz4'), state: 'started' }] },
                { person: person(locale, 'lana', 117), items: [{ id: 1, title: s('assignment3'), state: 'draft' }, { id: 2, title: s('quiz4'), state: 'nothing' }] },
                { person: person(locale, 'avin', 118), items: [{ id: 1, title: s('assignment3'), state: 'returned' }] },
            ]}
            pages={onePage(3)}
        />
    );
}

/** The letters of the scheme that a new university starts with. */
function bands(locale: Locale): Parameters<typeof CourseGrades>[0]['bands'] {
    const letters: readonly (readonly [key: TextKey, from: string, count: number])[] = [
        ['letterExcellent', '90', 6],
        ['letterVeryGood', '80', 11],
        ['letterGood', '70', 14],
        ['letterMedium', '60', 8],
        ['letterPass', '50', 4],
        ['letterFail', '0', 3],
    ];

    return letters.map(([key, from, count]) => ({ label: sample(locale, key), from, count }));
}

export function MarksOfCourse(): ReactNode {
    const { locale } = useLocale();
    const s = (key: TextKey): string => sample(locale, key);

    return (
        <CourseGrades
            {...inCourse(locale)}
            filter={{ column: null, total: 'so_far', band: null }}
            columns={[
                { id: 1, title: s('assignment3') },
                { id: 2, title: s('midterm') },
            ]}
            isUpdating={false}
            spread={{ students: 48, marked: 46, average: 72.84, median: 74.5, lowest: 31, highest: 97.25, passed: 43 }}
            bands={bands(locale)}
            rows={[
                { person: person(locale, 'zana', 104), percent: 31, letter: s('letterFail'), isPass: false },
                { person: person(locale, 'lana', 117), percent: 58.5, letter: s('letterPass'), isPass: true },
                { person: person(locale, 'avin', 118), percent: 97.25, letter: s('letterExcellent'), isPass: true },
            ]}
            pages={onePage(3)}
        />
    );
}

export function InactiveInCourse(): ReactNode {
    const { locale } = useLocale();

    return (
        <CourseInactive
            {...inCourse(locale)}
            days={14}
            students={48}
            isOver={false}
            rows={[
                { person: person(locale, 'zana', 104), lastActiveAt: null },
                { person: person(locale, 'lana', 117), lastActiveAt: '2026-11-30T19:12:00+03:00' },
            ]}
            pages={onePage(2)}
        />
    );
}

const course = (locale: Locale, id: number, code: string, title: TextKey, kind: string): { readonly id: number; readonly code: string; readonly title: string; readonly url: string } => ({
    id,
    code,
    title: sample(locale, title),
    url: `/courses/${id}/reports/${kind}`,
});

export function MissingInUnit(): ReactNode {
    const { locale } = useLocale();

    return (
        <UnitMissing
            {...inUnit(locale)}
            terms={[{ id: 1, name: sample(locale, 'autumn') }]}
            term={1}
            calculatedAt={today}
            rows={[
                { ...course(locale, 1, 'MATH 210', 'algebra', 'missing'), students: 120, activities: 5, expected: 598, missing: 214, behind: 81 },
                { ...course(locale, 1, 'CS 301', 'databases', 'missing'), students: 48, activities: 4, expected: 192, missing: 23, behind: 15 },
                { ...course(locale, 1, 'CS 305', 'networks', 'missing'), students: 46, activities: 3, expected: 138, missing: 4, behind: 4 },
            ].map((row, index) => ({ ...row, id: index + 1 }))}
            pages={onePage(3)}
        />
    );
}

export function MarksOfUnit(): ReactNode {
    const { locale } = useLocale();

    return (
        <UnitGrades
            {...inUnit(locale)}
            terms={[{ id: 1, name: sample(locale, 'autumn') }]}
            term={1}
            total="so_far"
            calculatedAt={today}
            rows={[
                { ...course(locale, 1, 'MATH 210', 'algebra', 'grades'), students: 120, marked: 118, average: 54.2, median: 52.5, passed: 71 },
                { ...course(locale, 1, 'CS 301', 'databases', 'grades'), students: 48, marked: 46, average: 72.84, median: 74.5, passed: 43 },
                { ...course(locale, 1, 'CS 305', 'networks', 'grades'), students: 46, marked: 46, average: 78.1, median: 80, passed: null },
            ].map((row, index) => ({ ...row, id: index + 1 }))}
            pages={onePage(3)}
        />
    );
}

export function InactiveInUnit(): ReactNode {
    const { locale } = useLocale();

    return (
        <UnitInactive
            {...inUnit(locale)}
            days={30}
            rows={[
                { person: { ...person(locale, 'zana', 104), url: '/user' }, lastActiveAt: null, courses: 6 },
                { person: { ...person(locale, 'lana', 117), url: null }, lastActiveAt: '2026-11-08T19:12:00+03:00', courses: 1 },
            ]}
            pages={onePage(2)}
        />
    );
}

export function ReportHasToWait(): ReactNode {
    return <Busy />;
}
