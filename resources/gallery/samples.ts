import { localeInfo, type Format, type Locale } from '@/i18n';
import type { SharedProps } from '@/shell';
import type { CourseSummary, UpcomingItem } from '@/ui';

import { sample } from './text';

export const timeZone = 'Asia/Baghdad';

/** Everything the server would send with a page. */
export function sharedProps(locale: Locale, appearance: Pick<SharedProps['appearance'], 'style' | 'theme'>): SharedProps {
    return {
        locale,
        timeZone,
        timeZoneLabel: null,
        appearance: { ...appearance, updateUrl: '/preferences' },
        university: { name: 'Kani', logoUrl: null },
        user: { name: sample(locale, 'avin'), initials: localeInfo[locale].dir === 'ltr' ? 'AM' : 'ئم', profileUrl: '/profile', settingsUrl: '/settings', logoutUrl: '/' },
        navigation: {
            primary: [
                { key: 'dashboard', label: sample(locale, 'dashboard'), href: '/dashboard', icon: 'home', badge: null },
                { key: 'course', label: sample(locale, 'courses'), href: '/courses', icon: 'courses', badge: null },
                { key: 'quiz', label: sample(locale, 'quizzes'), href: '/quiz', icon: 'clock', badge: 1 },
                { key: 'announcements', label: sample(locale, 'announcements'), href: '/announcements', icon: 'megaphone', badge: null },
                { key: 'grades', label: sample(locale, 'grades'), href: '/grades', icon: 'grades', badge: null },
                { key: 'components', label: sample(locale, 'components'), href: '/components', icon: 'settings', badge: null },
            ],
            sections: [
                {
                    key: 'cs301',
                    label: 'CS 301',
                    items: [
                        { key: 'participants', label: sample(locale, 'participants'), href: '/members', icon: 'users', badge: null },
                        { key: 'assignment', label: sample(locale, 'assignment4'), href: '/assignment', icon: 'file', badge: null },
                        { key: 'submissions', label: sample(locale, 'toGrade'), href: '/submissions', icon: 'check', badge: 4 },
                        { key: 'assignments', label: sample(locale, 'homework'), href: '/assignments', icon: 'page', badge: null },
                        { key: 'discussions', label: sample(locale, 'discussions'), href: '/discussions', icon: 'message', badge: 3 },
                    ],
                },
                {
                    key: 'admin',
                    label: sample(locale, 'administration'),
                    items: [
                        { key: 'users', label: sample(locale, 'users'), href: '/users', icon: 'users', badge: null },
                        { key: 'roles', label: sample(locale, 'roles'), href: '/roles', icon: 'key', badge: null },
                        { key: 'units', label: sample(locale, 'units'), href: '/units', icon: 'building', badge: null },
                        { key: 'all-courses', label: sample(locale, 'everyCourse'), href: '/all-courses', icon: 'courses', badge: null },
                        { key: 'terms', label: sample(locale, 'terms'), href: '/terms', icon: 'calendar', badge: null },
                        { key: 'student-system', label: sample(locale, 'studentSystem'), href: '/student-system', icon: 'download', badge: null },
                        { key: 'notification-rules', label: sample(locale, 'notificationRules'), href: '/notification-rules', icon: 'bell', badge: null },
                        { key: 'sign-in', label: sample(locale, 'signIn'), href: '/sign-in', icon: 'settings', badge: null },
                    ],
                },
            ],
        },
        unreadNotifications: 3,
        notificationsUrl: '/notifications',
        unreadUrl: null,
    };
}

const at = {
    quiz4: '2026-12-22T10:00:00+03:00',
    assignment3: '2026-12-23T23:59:00+03:00',
    problemSet9: '2026-12-24T23:59:00+03:00',
    essay: '2026-12-27T23:59:00+03:00',
    lab5: '2026-12-18T23:59:00+03:00',
} as const;

export const today = '2026-12-20T09:00:00+03:00';

export function courses(locale: Locale, { deadline }: Format): readonly CourseSummary[] {
    const comma = localeInfo[locale].dir === 'rtl' ? '،' : ',';
    const next = (key: keyof typeof at): string => `${sample(locale, key)}${comma} ${deadline(at[key])}`;

    return [
        { href: '/course', code: 'CS 301', title: sample(locale, 'databases'), teacher: sample(locale, 'rezan'), progress: 0.64, next: next('quiz4'), band: 1 },
        { href: '/course', code: 'CS 305', title: sample(locale, 'networks'), teacher: sample(locale, 'karwan'), progress: 0.48, next: next('assignment3'), band: 2 },
        { href: '/course', code: 'MATH 210', title: sample(locale, 'algebra'), teacher: sample(locale, 'hana'), progress: 0.71, next: next('problemSet9'), band: 3 },
        { href: '/course', code: 'ENG 102', title: sample(locale, 'writing'), teacher: sample(locale, 'shilan'), progress: 0.82, next: next('essay'), band: 4 },
        { href: '/course', code: 'CS 320', title: sample(locale, 'web'), teacher: sample(locale, 'dilshad'), progress: 0.35, next: sample(locale, 'lab5'), nextStatus: 'overdue', band: 5 },
    ];
}

export function upcoming(locale: Locale): readonly UpcomingItem[] {
    const due = `${sample(locale, 'due')} 23:59`;

    return [
        { key: 'lab5', href: '/course', title: sample(locale, 'lab5'), courseCode: 'CS 320', at: at.lab5, detail: `${sample(locale, 'wasDue')} 23:59`, status: 'overdue' },
        { key: 'quiz4', href: '/quiz', title: sample(locale, 'quiz4'), courseCode: 'CS 301', at: at.quiz4, detail: `${sample(locale, 'opens')} 10:00` },
        { key: 'assignment3', href: '/course', title: sample(locale, 'assignment3'), courseCode: 'CS 305', at: at.assignment3, detail: due },
        { key: 'problemSet9', href: '/course', title: sample(locale, 'problemSet9'), courseCode: 'MATH 210', at: at.problemSet9, detail: due },
    ];
}
