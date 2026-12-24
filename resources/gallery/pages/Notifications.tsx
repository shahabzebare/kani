import type { ComponentProps, ReactNode } from 'react';

import { useLocale, type Locale } from '@/i18n';

import { useNotificationsT, type NotificationsT } from '../../../Modules/Notifications/resources/js/components/useNotificationsT';
import Log from '../../../Modules/Notifications/resources/js/pages/Admin/Log';
import Rules from '../../../Modules/Notifications/resources/js/pages/Admin/Rules';
import Index from '../../../Modules/Notifications/resources/js/pages/Index';
import Settings from '../../../Modules/Notifications/resources/js/pages/Settings';
import { sample } from '../text';

type InboxProps = ComponentProps<typeof Index>;
type SettingsProps = ComponentProps<typeof Settings>;

const on = { isOn: true, isLocked: false };
const off = { isOn: false, isLocked: false };
const always = { isOn: true, isLocked: true };

const urls = { indexUrl: '/notifications', readUrl: '/notifications/read', settingsUrl: '/notification-settings' };

export function inboxProps(locale: Locale, t: NotificationsT): InboxProps {
    const course = sample(locale, 'databases');
    const activity = sample(locale, 'assignment4');
    const row = { excerpt: null, category: null, priority: 'normal', isRead: true, url: '/assignment', muteUrl: '/notifications/courses/1', isMuted: false } as const;

    return {
        ...urls,
        rows: [
            {
                ...row,
                id: 4,
                priority: 'critical',
                isRead: false,
                title: t('notifications.types.quiz.time_changed.title', { activity: sample(locale, 'quizzes') }),
                text: t('notifications.types.quiz.time_changed.text', { course, opens: '05/01/2027 09:00', closes: '05/01/2027 11:00' }),
                createdAt: '2026-12-20T08:40:00+03:00',
            },
            {
                ...row,
                id: 3,
                isRead: false,
                title: t('notifications.types.assignment.graded.title', { activity }),
                text: t('notifications.types.assignment.graded.text', { course }),
                createdAt: '2026-12-19T17:02:00+03:00',
            },
            {
                ...row,
                id: 2,
                title: t('notifications.types.assignment.due_soon.title', { activity, due: '20/12/2026 23:59' }),
                text: t('notifications.types.assignment.due_soon.text', { course }),
                createdAt: '2026-12-18T23:59:00+03:00',
                isMuted: true,
            },
            {
                ...row,
                id: 1,
                title: t('notifications.types.account.password_changed.title'),
                text: t('notifications.types.account.password_changed.text'),
                excerpt: 'Firefox',
                createdAt: '2026-12-02T10:15:00+03:00',
                muteUrl: null,
            },
        ],
        filter: { unread: false, before: null },
        next: 1,
    };
}

export function settingsProps(locale: Locale, t: NotificationsT): SettingsProps {
    return {
        categories: [
            {
                key: 'deadlines',
                types: [
                    { key: 'assignment.due_soon', name: t('notifications.types.assignment.due_soon.name'), channels: { email: on, push: on, whatsapp: off } },
                    { key: 'assignment.overdue', name: t('notifications.types.assignment.overdue.name'), channels: { email: on, push: on } },
                    { key: 'assignment.deadline_changed_earlier', name: t('notifications.types.assignment.deadline_changed_earlier.name'), channels: { email: always, push: on, whatsapp: on } },
                ],
            },
            {
                key: 'grades',
                types: [{ key: 'assignment.graded', name: t('notifications.types.assignment.graded.name'), channels: { email: on, push: off, whatsapp: off } }],
            },
        ],
        email: 'avin@example.edu',
        timing: { dailySummary: true, summaryHour: 17, quietHours: true, quietFrom: '23:00', quietTo: '07:00' },
        pausedUntil: null,
        pushKey: 'BAAA',
        devices: [
            { id: 1, label: 'Chrome · Android', endpoint: 'https://push.example/1', addedAt: '2026-12-02T10:15:00+03:00' },
            { id: 2, label: '', endpoint: 'https://push.example/2', addedAt: '2026-11-14T10:15:00+03:00' },
        ],
        whatsApp: { phone: null },
        mutedCourses: [{ title: sample(locale, 'databases'), url: '/notifications/courses/1' }],
        urls: {
            preferences: '/notifications/preferences',
            timing: '/notifications/timing',
            pause: '/notifications/pause',
            devices: '/notifications/devices',
            whatsApp: '/notifications/whatsapp',
        },
    };
}

export function rulesProps(t: NotificationsT): ComponentProps<typeof Rules> {
    return {
        types: [
            { key: 'assignment.due_soon', name: t('notifications.types.assignment.due_soon.name'), category: 'deadlines', isOn: true, rules: { email: 'permitted_on', push: 'permitted_on', whatsapp: 'permitted_off' } },
            { key: 'assignment.deadline_changed_earlier', name: t('notifications.types.assignment.deadline_changed_earlier.name'), category: 'deadlines', isOn: true, rules: { email: 'forced', push: 'permitted_on', whatsapp: 'permitted_on' } },
            { key: 'grades.released', name: t('notifications.types.grades.released.name'), category: 'grades', isOn: false, rules: { email: 'permitted_on', push: 'disallowed' } },
        ],
        channels: { email: true, push: true, whatsapp: false },
        rulesUrl: '/admin/notifications/rules',
        typesUrl: '/admin/notifications/types',
        logUrl: '/notification-log',
    };
}

export function logProps(locale: Locale, t: NotificationsT): ComponentProps<typeof Log> {
    const row = { reason: null, createdAt: '2026-12-20T08:40:00+03:00', sentAt: '2026-12-20T08:41:00+03:00', readAt: null, about: t('notifications.types.quiz.time_changed.name') };

    return {
        rows: [
            { ...row, id: 3, person: sample(locale, 'avin'), username: 's20261001', channel: 'whatsapp', status: 'read' },
            { ...row, id: 2, person: sample(locale, 'dilshad'), username: 'dilshad', channel: 'push', status: 'skipped', reason: t('notifications.reason.not_configured'), sentAt: null },
            { ...row, id: 1, person: sample(locale, 'hana'), username: 'hana', channel: 'email', status: 'failed', reason: t('notifications.reason.refused'), sentAt: null },
        ],
        next: 1,
        filter: { search: null, channel: null, status: null, before: null },
        logUrl: '/notification-log',
        rulesUrl: '/notification-rules',
    };
}

export function Inbox(): ReactNode {
    return <Index {...inboxProps(useLocale().locale, useNotificationsT())} />;
}

export function NotificationSettings(): ReactNode {
    return <Settings {...settingsProps(useLocale().locale, useNotificationsT())} />;
}

export function NotificationRules(): ReactNode {
    return <Rules {...rulesProps(useNotificationsT())} />;
}

export function NotificationLog(): ReactNode {
    return <Log {...logProps(useLocale().locale, useNotificationsT())} />;
}
