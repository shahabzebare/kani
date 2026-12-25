import type { ReactNode } from 'react';

import { useLocale, type Locale } from '@/i18n';
import type { CourseHeader } from '@/ui';

import { has } from '../../../Modules/Grades/resources/js/components/request';
import type { Cell, CellFlag, EntryDetails, Gradebook, GradebookRow, HistoryLine, MarksPageProps, Part, Report, ReportItem } from '../../../Modules/Grades/resources/js/components/types';
import Column from '../../../Modules/Grades/resources/js/pages/Column';
import GradebookPage from '../../../Modules/Grades/resources/js/pages/Gradebook';
import History from '../../../Modules/Grades/resources/js/pages/History';
import MyCourse from '../../../Modules/Grades/resources/js/pages/MyCourse';
import MyGrades from '../../../Modules/Grades/resources/js/pages/MyGrades';
import Setup from '../../../Modules/Grades/resources/js/pages/Setup';
import Student from '../../../Modules/Grades/resources/js/pages/Student';
import { onRequest, usePage, type GalleryRequest } from '../inertia';
import { groupPicker, sample, type TextKey } from '../text';

type Say = (key: TextKey) => string;

const midterm = 13;
const participation = 14;
const lastWeek = '2026-12-15T10:20:00+03:00';

function header(s: Say): CourseHeader {
    return {
        id: 1,
        code: 'CS 301',
        title: s('databases'),
        url: '/course',
        isVisible: true,
        isArchived: false,
        tabs: [
            { key: 'course', label: s('content'), url: '/course' },
            { key: 'members', label: s('participants'), url: '/members' },
            { key: 'grades', label: s('grades'), url: '/courses/1/grades' },
            { key: 'settings', label: s('courseSettings'), url: '/course-settings' },
        ],
    };
}

function category(id: number, title: string, share: string, given: Partial<Extract<Part, { type: 'category' }>> = {}): Part {
    return {
        type: 'category',
        id,
        parentId: 1,
        depth: 1,
        title,
        weight: share,
        share,
        releaseState: 'released',
        releaseAt: null,
        isShown: true,
        item: null,
        category: { aggregation: 'points', dropLowest: 0, dropsLowest: false, sum: '20' },
        ...given,
    };
}

function column(id: number, parentId: number, title: string, maxPoints: string, share: string, given: Partial<Extract<Part, { type: 'item' }>> = {}): Part {
    return {
        type: 'item',
        id,
        parentId,
        depth: 2,
        title,
        weight: null,
        share,
        releaseState: 'released',
        releaseAt: null,
        isShown: true,
        category: null,
        item: { maxPoints, passPoints: null, code: null, isManual: false, isExtraCredit: false, countsTowardsTotal: true, isLocked: false, lockAt: null },
        ...given,
    };
}

export function gradebook(s: Say): Gradebook {
    const facts = { passPoints: null, code: null, isManual: true, isExtraCredit: false, countsTowardsTotal: true, isLocked: false, lockAt: null };

    return {
        maxPoints: '100',
        passPercent: '50',
        displayDecimals: 1,
        allowOverMax: false,
        isUpdating: false,
        hasFailed: false,
        updatedAt: lastWeek,
        parts: [
            category(1, s('courseTotal'), '100', { parentId: null, depth: 0, weight: null, category: { aggregation: 'weighted', dropLowest: 0, dropsLowest: false, sum: '100' } }),
            category(2, s('coursework'), '40', { category: { aggregation: 'points', dropLowest: 1, dropsLowest: true, sum: '30' } }),
            column(11, 2, s('quiz4'), '10', '20'),
            column(12, 2, s('assignment4'), '10', '20'),
            category(3, s('exams'), '60'),
            column(midterm, 3, s('midtermExam'), '30', '25', { item: { ...facts, maxPoints: '30', passPoints: '15', code: 'MID1' } }),
            column(15, 3, s('finalExam'), '50', '35', {
                item: { ...facts, maxPoints: '50', lockAt: '2027-02-10T16:00' },
                releaseState: 'scheduled',
                releaseAt: '2027-02-01T09:00:00+03:00',
                isShown: false,
            }),
            column(participation, 1, s('participation'), '5', '5', {
                depth: 1,
                weight: '5',
                item: { ...facts, maxPoints: '5', isExtraCredit: true, isLocked: true },
                releaseState: 'hidden',
                isShown: false,
            }),
        ],
    };
}

const cell = (points: string | null, flags: readonly CellFlag[] = []): Cell => ({ points, version: 1, flags });

export function rows(s: Say): readonly GradebookRow[] {
    return [
        {
            id: 101,
            name: s('avin'),
            initials: 'AM',
            studentNumber: 'S-2024-0118',
            cells: { 11: cell('9.5'), 12: cell('9', ['override', 'feedback']), [midterm]: cell('24'), [participation]: cell('4') },
            categories: { 2: '92.5', 3: '80' },
            running: '86.4',
            official: '54',
            letter: s('letterPass'),
            isPass: true,
        },
        {
            id: 102,
            name: s('zana'),
            initials: 'ZE',
            studentNumber: 'S-2024-0121',
            cells: { 11: cell('7'), 12: cell('6', ['provisional']), [midterm]: cell('12.5', ['below_pass']) },
            categories: { 2: '65', 3: '41.6667' },
            running: '55.8',
            official: '36',
            letter: s('letterFail'),
            isPass: false,
        },
        {
            id: 103,
            name: s('lana'),
            initials: 'LY',
            studentNumber: 'S-2024-0134',
            cells: { 11: cell('4', ['dropped']), 12: cell(null, ['excluded']), [midterm]: cell('0', ['absent']) },
            categories: { 2: null, 3: '0' },
            running: '0',
            official: '0',
            letter: s('letterFail'),
            isPass: false,
        },
    ];
}

function history(s: Say): readonly HistoryLine[] {
    const line = { student: s('avin'), actor: s('rezan'), source: 'gradebook', reason: null };

    return [
        { ...line, id: 9, at: lastWeek, type: 'override_set', part: s('assignment4'), reason: s('recount'), changes: [{ field: 'points', old: '7', new: '9' }] },
        { ...line, id: 8, at: '2026-12-14T13:05:00+03:00', type: 'excluded', student: s('lana'), part: s('assignment4'), reason: s('medicalLeave'), changes: [] },
        { ...line, id: 7, at: '2026-12-14T09:00:00+03:00', type: 'released', student: null, part: s('midtermExam'), actor: null, source: 'schedule', changes: [] },
        {
            ...line,
            id: 6,
            at: '2026-12-10T11:40:00+03:00',
            type: 'item_changed',
            student: null,
            part: s('midtermExam'),
            changes: [
                { field: 'max_points', old: '25', new: '30' },
                { field: 'lock_at', old: null, new: '2027-02-10T13:00:00Z' },
                { field: 'is_extra_credit', old: true, new: false },
            ],
        },
        { ...line, id: 5, at: '2026-12-09T08:15:00+03:00', type: 'category_changed', student: null, part: s('exams'), changes: [{ field: 'aggregation', old: 'weighted', new: 'points' }] },
        { ...line, id: 4, at: '2026-12-08T08:15:00+03:00', type: 'mark_set', part: '', actor: null, source: 'quiz', changes: [{ field: 'points', old: null, new: '9.5' }] },
    ];
}

export function details(s: Say, columnId: number, known: Cell | undefined): EntryDetails {
    const shown = known ?? { points: null, version: 0, flags: [] };
    const isOverridden = shown.flags.includes('override');

    return {
        cell: shown,
        isManual: columnId >= midterm,
        isLocked: columnId === participation,
        activityPoints: isOverridden ? '7' : null,
        overrideReason: isOverridden ? s('recount') : null,
        overriddenBy: isOverridden ? s('rezan') : null,
        overriddenAt: isOverridden ? lastWeek : null,
        excludedReason: shown.flags.includes('excluded') ? s('medicalLeave') : null,
        isReasonVisible: false,
        withheldReason: null,
        feedback: shown.flags.includes('feedback') ? s('goodWork') : null,
        history: isOverridden ? history(s).slice(0, 1) : [],
    };
}

/** Saves what is typed, the way the server would. */
function answer(s: Say, { method, url, data }: GalleryRequest): unknown {
    const [, columnId = '', userId = ''] = /columns\/(\d+)\/(?:marks|students\/(\d+))/.exec(url) ?? [];
    const known = rows(s);

    if (method === 'get') {
        return details(s, Number(columnId), known.find(({ id }) => String(id) === userId)?.cells[columnId]);
    }

    const marks: readonly unknown[] = has(data, 'marks') && Array.isArray(data.marks) ? data.marks : [];
    const saved = marks.flatMap((mark) => {
        const row = has(mark, 'userId', 'points', 'version') ? known.find(({ id }) => id === mark.userId) : undefined;

        return row === undefined || !has(mark, 'points', 'version')
            ? []
            : [{ ...row, cells: { ...row.cells, [columnId]: { points: mark.points === '' ? null : mark.points, version: Number(mark.version) + 1, flags: [] } } }];
    });

    return { rows: saved, errors: {}, conflicts: [] };
}

function useSay(): Say {
    const { locale } = useLocale();

    return (key) => sample(locale, key);
}

export function marksPage(locale: Locale): MarksPageProps {
    const s: Say = (key) => sample(locale, key);
    onRequest((request) => answer(s, request));

    return { course: header(s), gradebook: gradebook(s), rows: rows(s), pages: { page: 1, perPage: 50, total: 3 }, filter: { search: null, group: null }, groups: groupPicker(locale), canEdit: true };
}

export const averages = { items: { 11: '6.83', 12: '7.5', 13: '12.17' }, categories: { 1: '47.4', 2: '78.75', 3: '40.6' } };

export function Grades(): ReactNode {
    const { locale } = useLocale();

    return <GradebookPage {...marksPage(locale)} canExport averages={averages} />;
}

export function GradeColumn(): ReactNode {
    const { locale } = useLocale();
    const { url } = usePage();

    return <Column key={url} {...marksPage(locale)} columnId={Number(/columns\/(\d+)/.exec(url)?.[1] ?? midterm)} />;
}

export function GradebookSetup(): ReactNode {
    const s = useSay();
    const letters = [
        { label: s('letterExcellent'), from: '90', isPass: true },
        { label: s('letterVeryGood'), from: '80', isPass: true },
        { label: s('letterGood'), from: '70', isPass: true },
        { label: s('letterMedium'), from: '60', isPass: true },
        { label: s('letterPass'), from: '50', isPass: true },
        { label: s('letterFail'), from: '0', isPass: false },
    ];

    return <Setup course={header(s)} gradebook={gradebook(s)} letters={letters} canEdit />;
}

export function GradeHistory(): ReactNode {
    const s = useSay();
    const columns = gradebook(s).parts.flatMap(({ type, id, title }) => (type === 'item' ? [{ id, title }] : []));

    return <History course={header(s)} lines={history(s)} older={4} isFirst filter={{ student: null, column: null, revised: false }} student={null} columns={columns} />;
}

export function report(s: Say, isStaff: boolean): Report {
    const item = (id: number, title: TextKey, maxPoints: string, points: string | null, given: Partial<ReportItem> = {}): ReportItem => ({
        id,
        title: s(title),
        maxPoints,
        points,
        flags: [],
        isExtraCredit: false,
        countsTowardsTotal: true,
        contribution: null,
        feedback: null,
        reason: null,
        releasedAt: points === null ? null : lastWeek,
        isShown: true,
        ...given,
    });

    return {
        maxPoints: '100',
        displayDecimals: 1,
        isUpdating: false,
        running: '86.4',
        final: isStaff ? '54.2' : null,
        official: null,
        letter: null,
        isPass: null,
        counted: 3,
        total: 4,
        sections: [
            {
                id: 1,
                title: null,
                depth: 1,
                share: null,
                percent: null,
                items: [item(participation, 'participation', '5', '4', { isExtraCredit: true, isShown: false, contribution: '4' })],
            },
            {
                id: 2,
                title: s('coursework'),
                depth: 1,
                share: '40',
                percent: '92.5',
                items: [
                    item(11, 'quiz4', '10', '9.5', { contribution: '19' }),
                    item(12, 'assignment4', '10', '9', { feedback: s('goodWork'), flags: isStaff ? ['override', 'feedback'] : [], contribution: '18' }),
                    item(16, 'lab5', '10', null, { flags: ['excluded'], reason: s('medicalLeave') }),
                ],
            },
            {
                id: 3,
                title: s('exams'),
                depth: 1,
                share: '60',
                percent: '80',
                items: [item(midterm, 'midtermExam', '30', '24', { contribution: '20' }), item(15, 'finalExam', '50', null, { isShown: false })],
            },
        ],
    };
}

export function StudentGrades(): ReactNode {
    const s = useSay();
    onRequest((request) => answer(s, request));

    return <Student course={header(s)} student={{ id: 101, name: s('avin'), studentNumber: 'S-2024-0118' }} report={report(s, true)} canEdit />;
}

export function OwnCourseGrades(): ReactNode {
    const s = useSay();

    return <MyCourse course={header(s)} report={report(s, false)} />;
}

export function OwnGrades(): ReactNode {
    const s = useSay();
    const course = { url: '/own-course-grades', isArchived: false, isStudent: true };

    return (
        <MyGrades
            pages={{ page: 1, perPage: 50, total: 4 }}
            courses={[
                { ...course, id: 1, code: 'CS 301', title: s('databases'), running: '86.4', counted: 3, total: 4 },
                { ...course, id: 2, code: 'CS 305', title: s('networks'), running: '71.25', counted: 5, total: 9 },
                { ...course, id: 3, code: 'MATH 210', title: s('algebra'), running: null, counted: 0, total: 6 },
                { ...course, id: 4, code: 'ENG 102', title: s('writing'), url: '/courses/1/grades', isArchived: true, isStudent: false, running: null, counted: 0, total: 0 },
            ]}
        />
    );
}
