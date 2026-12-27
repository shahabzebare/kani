import { localeInfo, type Locale } from '@/i18n';
import type { SharedProps } from '@/shell';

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
        user: { name: sample(locale, 'avin'), givenName: sample(locale, 'avin').split(' ')[0] ?? '', initials: localeInfo[locale].dir === 'ltr' ? 'AM' : 'ئم', profileUrl: '/profile', settingsUrl: '/settings', logoutUrl: '/' },
        navigation: {
            primary: [
                { key: 'dashboard', label: sample(locale, 'dashboard'), href: '/dashboard', icon: 'home', badge: null },
                { key: 'course', label: sample(locale, 'courses'), href: '/courses', icon: 'courses', badge: null },
                { key: 'deadlines', label: sample(locale, 'deadlines'), href: '/deadlines', icon: 'calendar', badge: null },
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
                        { key: 'reports', label: sample(locale, 'reports'), href: '/admin/reports/missing', icon: 'table', badge: null },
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

export const today = '2026-12-20T09:00:00+03:00';
