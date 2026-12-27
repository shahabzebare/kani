import type { ReactNode } from 'react';

import { useLocale, type Locale } from '@/i18n';

import type { AgendaRow, HomeCourse } from '../../../Modules/Dashboard/resources/js/components/types';
import Deadlines from '../../../Modules/Dashboard/resources/js/pages/Deadlines';
import Home from '../../../Modules/Dashboard/resources/js/pages/Home';
import { today } from '../samples';
import { sample, type TextKey } from '../text';
import { sampleFeed } from './Communication';

function row(locale: Locale, title: TextKey, courseCode: string, at: string, changes: Partial<AgendaRow> = {}): AgendaRow {
    return {
        key: title,
        courseCode,
        title: sample(locale, title),
        url: '/assignment',
        at,
        moment: 'due',
        lateUntil: null,
        isExtended: false,
        status: 'open',
        submitted: null,
        students: null,
        isVisible: true,
        ...changes,
    };
}

function toDo(locale: Locale): readonly [AgendaRow, AgendaRow, AgendaRow, AgendaRow] {
    return [
        row(locale, 'lab5', 'CS 320', '2026-12-18T23:59:00+03:00', { status: 'overdue', lateUntil: '2026-12-25T23:59:00+03:00' }),
        row(locale, 'quiz4', 'CS 301', '2026-12-22T10:00:00+03:00', { moment: 'opens', url: '/quiz-start' }),
        row(locale, 'assignment3', 'CS 305', '2026-12-23T23:59:00+03:00'),
        row(locale, 'essay', 'ENG 102', '2026-12-29T23:59:00+03:00', { isExtended: true }),
    ];
}

function expected(locale: Locale): readonly AgendaRow[] {
    const teaching = { status: null, submitted: 12, students: 48 } as const;

    return [
        row(locale, 'assignment4', 'CS 301', '2026-12-21T23:59:00+03:00', teaching),
        row(locale, 'midterm', 'CS 301', '2026-12-28T11:00:00+03:00', { ...teaching, moment: 'closes', submitted: 0, isVisible: false }),
    ];
}

function courses(locale: Locale): readonly HomeCourse[] {
    const [lab, quiz, assignment, essay] = toDo(locale);
    const course = (id: number, code: string, title: TextKey, teacher: TextKey, next: AgendaRow | null): HomeCourse => ({
        id,
        code,
        title: sample(locale, title),
        url: '/course',
        teachers: [sample(locale, teacher)],
        isVisible: true,
        next,
    });

    return [
        course(4, 'CS 320', 'web', 'dilshad', lab),
        course(5, 'CS 301', 'databases', 'rezan', quiz),
        course(6, 'CS 305', 'networks', 'karwan', assignment),
        course(8, 'ENG 102', 'writing', 'shilan', essay),
        course(7, 'MATH 210', 'algebra', 'hana', null),
    ];
}

const nothing = {
    now: today,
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

export function Dashboard(): ReactNode {
    const { locale } = useLocale();
    const news = sampleFeed(locale);

    return (
        <Home
            {...nothing}
            term={{ name: sample(locale, 'autumn'), week: 12 }}
            courses={courses(locale)}
            courseCount={5}
            isStudent
            toDo={toDo(locale)}
            urgent={news[0] ?? null}
            announcements={news}
        />
    );
}

export function TeacherHome(): ReactNode {
    const { locale } = useLocale();
    const work = { courseCode: 'CS 301', url: '/submissions' };

    return (
        <Home
            {...nothing}
            term={{ name: sample(locale, 'autumn'), week: 12 }}
            courses={courses(locale)
                .slice(1, 3)
                .map((course) => ({ ...course, next: null, isVisible: course.id === 5 }))}
            courseCount={2}
            isTeacher
            expected={expected(locale)}
            toGrade={[
                { ...work, key: 'assignment-1', title: sample(locale, 'assignment3'), count: 31, since: '2026-12-14T20:10:00+03:00' },
                { ...work, key: 'quiz-2', title: sample(locale, 'quiz4'), url: '/quiz-marking', count: 1, since: '2026-12-19T11:00:00+03:00' },
            ]}
            toGradeCount={32}
            announcements={sampleFeed(locale).slice(1)}
        />
    );
}

export function AdminHome(): ReactNode {
    const { locale } = useLocale();

    return (
        <Home
            {...nothing}
            attention={[
                {
                    key: 'sis.problems',
                    tone: 'info',
                    title: `${sample(locale, 'studentSystem')}: 3`,
                    text: '',
                    url: '/sync-problems',
                    action: sample(locale, 'seeAll'),
                },
            ]}
        />
    );
}

export function EveryDeadline(): ReactNode {
    const { locale } = useLocale();
    const [lab, quiz, assignment, essay] = toDo(locale);

    return (
        <Deadlines
            now={today}
            view="all"
            rows={[lab, quiz, { ...assignment, status: 'submitted' as const }, ...expected(locale), essay].toSorted((a, b) => a.at.localeCompare(b.at))}
            counts={{ overdue: 1, week: 3, month: 5 }}
            pages={{ page: 1, perPage: 25, total: 6 }}
        />
    );
}
