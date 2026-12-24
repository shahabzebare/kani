import { fireEvent, screen, waitFor, within } from '@testing-library/react';
import type { ReactNode } from 'react';
import { afterEach, describe, expect, it, vi, type MockInstance } from 'vitest';

import { locales } from '@/i18n';
import { ShellTools } from '@/shell/ShellTools';

import { router, usePage } from '../../../../resources/gallery/inertia';
import { Inbox, inboxProps, logProps, NotificationLog, NotificationRules, NotificationSettings, settingsProps } from '../../../../resources/gallery/pages/Notifications';
import { renderPage } from '../../../../tests/js/render';
import { useNotificationsT, type NotificationsT } from '../../resources/js/components/useNotificationsT';
import Log from '../../resources/js/pages/Admin/Log';
import Index from '../../resources/js/pages/Index';
import Settings from '../../resources/js/pages/Settings';

type Verb = 'put' | 'post' | 'delete' | 'visit' | 'reload';

const watch = (verb: Verb): MockInstance => vi.spyOn(router, verb).mockReturnValue(undefined);
const press = (name: string): void => {
    fireEvent.click(screen.getByRole('button', { name }));
};

function With({ children }: { readonly children: (t: NotificationsT) => ReactNode }): ReactNode {
    return children(useNotificationsT());
}

function Bell(): ReactNode {
    return <ShellTools shared={usePage().props} />;
}

afterEach(() => {
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
    vi.useRealTimers();
});

describe('every page', () => {
    const all = Object.entries({ Inbox, NotificationSettings, NotificationRules, NotificationLog }).flatMap(([name, Page]) => locales.map((locale) => ({ name, Page, locale })));

    it.each(all)('$name has one main heading and all its texts in $locale', async ({ Page, locale }) => {
        const { container } = await renderPage(<Page />, { locale });

        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(container.textContent).not.toMatch(/notifications\.[a-z]|undefined|NaN|:[a-z]+\b/);
    });
});

describe('the list', () => {
    it('says what is new, and marks all as read', async () => {
        const put = watch('put');
        await renderPage(<Inbox />);

        expect(screen.getAllByText('New')).toHaveLength(2);
        press('Mark all as read');
        expect(put).toHaveBeenCalledWith('/notifications/read', {}, expect.anything());
    });

    it('mutes a course, and takes that back', async () => {
        const put = watch('put');
        const remove = watch('delete');
        await renderPage(<Inbox />);
        const [first, , third] = screen.getAllByRole('button', { name: /^Actions for/ });

        fireEvent.click(first ?? document.body);
        fireEvent.click(screen.getByRole('menuitem', { name: 'Mute this course' }));
        expect(put).toHaveBeenCalledWith('/notifications/courses/1', {}, expect.anything());

        fireEvent.click(third ?? document.body);
        fireEvent.click(screen.getByRole('menuitem', { name: 'Unmute this course' }));
        expect(remove).toHaveBeenCalledWith('/notifications/courses/1', expect.anything());
    });

    it('filters and pages through the address', async () => {
        const visit = watch('visit');
        await renderPage(<With>{(t) => <Index {...inboxProps('en', t)} filter={{ unread: true, before: 9 }} next={5} />}</With>);

        expect(screen.getByRole('link', { name: 'Older' }).getAttribute('href')).toBe('#notifications?unread=1&before=5');
        expect(screen.getByRole('link', { name: 'Newest' }).getAttribute('href')).toBe('#notifications?unread=1');
        press('All');
        expect(visit).toHaveBeenCalledWith('/notifications');
    });

    it('says so when it is empty', async () => {
        await renderPage(<With>{(t) => <Index {...inboxProps('en', t)} rows={[]} next={null} />}</With>);

        expect(screen.getByText('No notifications yet')).toBeDefined();
        expect(screen.queryByRole('button', { name: 'Mark all as read' })).toBeNull();
    });
});

describe('the preferences', () => {
    it('save a switch at once, and show what the university requires', async () => {
        const put = watch('put');
        await renderPage(<NotificationSettings />);

        fireEvent.click(screen.getByRole('switch', { name: 'An assignment is due soon: Email' }));

        expect(put).toHaveBeenCalledWith('/notifications/preferences', { types: ['assignment.due_soon'], channel: 'email', enabled: false }, expect.anything());
        expect(screen.getByText('Always')).toBeDefined();
        expect(screen.queryByRole('switch', { name: 'A deadline is moved earlier: Email' })).toBeNull();
    });

    it('save the times', async () => {
        const post = watch('post');
        await renderPage(<NotificationSettings />);

        fireEvent.change(screen.getByLabelText('Send at'), { target: { value: '8' } });
        fireEvent.change(screen.getByLabelText('To'), { target: { value: '23:00' } });
        expect(screen.getByText('The start and the end must be different.')).toBeDefined();
        fireEvent.change(screen.getByLabelText('To'), { target: { value: '06:30' } });
        press('Save');

        expect(post).toHaveBeenCalledWith('/notifications/timing', { dailySummary: true, summaryHour: 8, quietHours: true, quietFrom: '23:00', quietTo: '06:30' }, expect.anything());
    });

    it('pause, and end the pause', async () => {
        const put = watch('put');
        const { unmount } = await renderPage(<NotificationSettings />);
        press('Pause for 3 days');
        expect(put).toHaveBeenCalledWith('/notifications/pause', { days: 3 }, expect.anything());
        unmount();

        await renderPage(<With>{(t) => <Settings {...settingsProps('en', t)} pausedUntil="2026-12-25T09:00:00+03:00" />}</With>);
        press('End the pause');
        expect(put).toHaveBeenLastCalledWith('/notifications/pause', { days: null }, expect.anything());
    });

    it('connect WhatsApp with a code', async () => {
        const reload = watch('reload');
        await renderPage(<NotificationSettings />, { flash: { whatsApp: { text: 'KANI 123456', url: 'https://wa.me/964?text=KANI%20123456' } } });

        expect(screen.getByText('KANI 123456')).toBeDefined();
        expect(screen.getByRole('link', { name: 'Open WhatsApp' }).getAttribute('href')).toBe('https://wa.me/964?text=KANI%20123456');
        press('I have sent it');
        expect(reload).toHaveBeenCalled();
    });

    it('stop WhatsApp, and unmute a course', async () => {
        const remove = watch('delete');
        await renderPage(<With>{(t) => <Settings {...settingsProps('en', t)} whatsApp={{ phone: '+9647501234567' }} />}</With>);

        press('Stop WhatsApp messages');
        expect(remove).toHaveBeenLastCalledWith('/notifications/whatsapp', expect.anything());
        press('Unmute Database Systems');
        expect(remove).toHaveBeenLastCalledWith('/notifications/courses/1', expect.anything());
    });

    it('show only what the university has set up', async () => {
        await renderPage(<With>{(t) => <Settings {...settingsProps('en', t)} pushKey={null} whatsApp={null} categories={[]} mutedCourses={[]} email={null} />}</With>);

        expect(screen.queryByText('This phone or computer')).toBeNull();
        expect(screen.queryByText('Connect WhatsApp')).toBeNull();
        expect(screen.getByText('Your account has no email address yet. Add one in your profile.')).toBeDefined();
    });
});

describe('the administration', () => {
    it('changes a rule, but never makes WhatsApp a must', async () => {
        const put = watch('put');
        await renderPage(<NotificationRules />);

        const whatsApp = screen.getByRole('combobox', { name: 'An assignment is due soon: WhatsApp' });
        expect(within(whatsApp).queryByRole('option', { name: 'Always' })).toBeNull();
        expect(screen.getByText('WhatsApp is not set up or doesn\'t answer. Messages go by email and push instead.')).toBeDefined();

        fireEvent.change(screen.getByRole('combobox', { name: 'An assignment is due soon: Email' }), { target: { value: 'forced' } });
        expect(put).toHaveBeenLastCalledWith('/admin/notifications/rules', { type: 'assignment.due_soon', channel: 'email', rule: 'forced' }, expect.anything());

        fireEvent.click(screen.getByRole('switch', { name: 'Send “New grades are released”' }));
        expect(put).toHaveBeenLastCalledWith('/admin/notifications/types', { type: 'grades.released', enabled: true }, expect.anything());
    });

    it('finds a message in the log, and sends failed ones again', async () => {
        const visit = watch('visit');
        const post = watch('post');
        await renderPage(<NotificationLog />);

        fireEvent.change(screen.getByLabelText('Name, username or email'), { target: { value: 'avin' } });
        press('Search');
        expect(visit).toHaveBeenLastCalledWith('/notification-log?search=avin');
        fireEvent.change(screen.getByLabelText('Status'), { target: { value: 'failed' } });
        expect(visit).toHaveBeenLastCalledWith('/notification-log?search=avin&status=failed');
        fireEvent.change(screen.getByLabelText('Sent by'), { target: { value: 'push' } });
        expect(visit).toHaveBeenLastCalledWith('/notification-log?search=avin&channel=push');

        press('Send failed ones of today again');
        fireEvent.click(screen.getByRole('menuitem', { name: 'Email' }));
        expect(post).toHaveBeenCalledWith('/notification-log/email/retry', {}, expect.anything());
    });

    it('says when nothing was found', async () => {
        await renderPage(<With>{(t) => <Log {...logProps('en', t)} rows={[]} next={null} filter={{ search: 'x', channel: null, status: null, before: 7 }} />}</With>);

        expect(screen.getByText('No messages found')).toBeDefined();
        expect(screen.getByRole('link', { name: 'Newest' }).getAttribute('href')).toBe('#notification-log?search=x');
    });
});

describe('the bell', () => {
    const props = { unreadUrl: '/notifications/unread', unreadNotifications: 0 };

    it('counts without the page waiting for it, and says when something arrives', async () => {
        vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval'] });
        let unread = 2;
        vi.stubGlobal('fetch', vi.fn<() => Promise<Response>>(async () => Promise.resolve(Response.json({ unread }))));
        const visit = watch('visit');
        await renderPage(<Bell />, { props });

        await waitFor(() => screen.getByRole('link', { name: 'Notifications, 2 new' }));
        expect(screen.queryByText('You have a new notification.')).toBeNull();

        unread = 3;
        vi.advanceTimersByTime(60_000);
        await waitFor(() => screen.getByText('You have a new notification.'));
        press('Show');
        expect(visit).toHaveBeenCalledWith('/notifications');
    });

    it('stays as it is without a connection, with a strange answer, and while nobody looks', async () => {
        vi.useFakeTimers({ toFake: ['setInterval', 'clearInterval'] });
        const answers = [Promise.reject(new Error('offline')), Promise.resolve(Response.json({ unread: 'many' })), Promise.resolve(new Response('', { status: 500 }))];
        const fetch = vi.fn<() => Promise<Response>>(async () => answers.shift() ?? Promise.resolve(Response.json({ unread: 1 })));
        vi.stubGlobal('fetch', fetch);
        await renderPage(<Bell />, { props });

        vi.advanceTimersByTime(120_000);
        await waitFor(() => {
            expect(fetch).toHaveBeenCalledTimes(3);
        });
        expect(screen.getByRole('link', { name: 'Notifications' })).toBeDefined();

        vi.spyOn(document, 'visibilityState', 'get').mockReturnValue('hidden');
        vi.advanceTimersByTime(120_000);
        expect(fetch).toHaveBeenCalledTimes(3);
    });
});
