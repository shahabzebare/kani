import { act, fireEvent, screen, waitFor, within } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi, type MockInstance } from 'vitest';

import { locales } from '@/i18n';

import { router } from '../../../../resources/gallery/inertia';
import * as pages from '../../../../resources/gallery/pages/Communication';
import { renderPage } from '../../../../tests/js/render';
import Announcement from '../../resources/js/pages/Announcement';
import AnnouncementForm from '../../resources/js/pages/AnnouncementForm';
import Announcements from '../../resources/js/pages/Announcements';
import Board from '../../resources/js/pages/Board';
import Discussions from '../../resources/js/pages/Discussions';

const { sampleFeed, samplePost: _post, ...allPages } = pages;
const { DiscussionBoard, DiscussionTopic, EveryAnnouncement, NewDiscussion, NewsOfCourse, NewTopic, ReadAnnouncement, WriteAnnouncement } = pages;

const post = (): MockInstance<typeof router.post> => vi.spyOn(router, 'post').mockReturnValue(undefined);
const put = (): MockInstance<typeof router.put> => vi.spyOn(router, 'put').mockReturnValue(undefined);
const button = (name: string | RegExp): HTMLElement => screen.getByRole('button', { name });
const press = (name: string | RegExp): void => {
    fireEvent.click(button(name));
};
const choose = (name: string): void => {
    fireEvent.click(screen.getByRole('menuitem', { name }));
};
const type = (label: string | RegExp, value: string): void => {
    fireEvent.change(screen.getByLabelText(label), { target: { value } });
};

const course = { id: 1, code: 'CS 301', title: 'Database Systems', url: '/courses/1', isVisible: true, isArchived: false, tabs: [] };
const onePage = { page: 1, perPage: 20, total: 0 };

function hasAnswer(options: unknown): options is { readonly onSuccess: () => void } {
    return typeof options === 'object' && options !== null && 'onSuccess' in options;
}

/** Tells the page that the server accepted what it sent. */
function accept(options: unknown): void {
    if (hasAnswer(options)) {
        act(options.onSuccess);
    }
}

const scrollIntoView = vi.fn<() => void>();

beforeEach(() => {
    vi.useFakeTimers({ toFake: ['Date'], now: new Date('2026-12-22T21:59:00+03:00') });
    scrollIntoView.mockClear();
    Element.prototype.scrollIntoView = scrollIntoView;
});

afterEach(() => {
    vi.useRealTimers();
    vi.restoreAllMocks();
});

describe('every page', () => {
    const all = Object.entries(allPages).flatMap(([name, Page]) => locales.map((locale) => ({ name, Page, locale })));

    it.each(all)('$name has one main heading and all its texts in $locale', async ({ Page, locale }) => {
        const { container } = await renderPage(<Page />, { locale });

        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(container.textContent).not.toMatch(/(announcements|communication|discussions)\.[a-z]|undefined|NaN|:[a-z]+\b/);
    });
});

describe('the list of announcements', () => {
    it('marks what is new and urgent, and says where it comes from and when', async () => {
        await renderPage(<EveryAnnouncement />);
        const [first, second, third] = screen.getAllByRole('listitem');

        expect(first?.textContent).toContain('NewUrgent');
        expect(first?.textContent).toContain('Sample UniversityDr. Hana Jalal2 hours ago');
        expect(second?.textContent).toContain('Pinned');
        expect(second?.textContent).toContain('3 days ago');
        expect(third?.textContent).toContain('30 Nov 2026');
        expect(screen.queryByRole('link', { name: 'New announcement' })).toBeNull();
    });

    it('says so when there are none', async () => {
        await renderPage(<Announcements announcements={[]} pages={onePage} notPublished={[]} createUrl="/announcements/create" />);

        expect(screen.getByText('No announcements yet')).toBeDefined();
        expect(screen.getByRole('link', { name: 'New announcement' })).toBeDefined();
    });

    it('shows a teacher what is not published yet, and more pages', async () => {
        await renderPage(<NewsOfCourse />);

        const waiting = screen.getByRole('region', { name: 'Not published yet' });
        expect(within(waiting).getByText('Planned for Sun 27 Dec, 08:00')).toBeDefined();
        expect(within(waiting).getByText('Draft')).toBeDefined();
        expect(screen.getByRole('link', { name: '2' }).getAttribute('href')).toBe('#courses/1/announcements?page=2');
    });
});

describe('an announcement', () => {
    it('shows its author how many people read it, and asks before it deletes', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        await renderPage(<ReadAnnouncement />);
        expect(screen.getByText('Read by 31 people')).toBeDefined();
        expect(screen.getByText('At the top until 05 Jan 2027')).toBeDefined();

        press('Delete');
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Cancel' }));
        expect(remove).not.toHaveBeenCalled();

        press('Delete');
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Delete' }));
        expect(remove).toHaveBeenCalledWith('/announcements/1');
    });

    it('shows a reader only the text', async () => {
        const [first] = sampleFeed('en');
        await renderPage(first === undefined ? null : <Announcement course={null} announcement={first} body="<p>Stay home.</p>" files={[]} pinnedUntil={null} manage={null} />);

        expect(screen.getByText('Stay home.')).toBeDefined();
        expect(screen.queryByText(/^Read by/)).toBeNull();
        expect(screen.queryByRole('button', { name: 'Delete' })).toBeNull();
    });

    it.each([
        ['draft', 'This is a draft'],
        ['scheduled', 'This is not published yet'],
    ] as const)('says that a %s is not published', async (status, text) => {
        const [first] = sampleFeed('en');
        const manage = { editUrl: '/announcements/1/edit', action: '/announcements/1', readBy: 0 };
        await renderPage(first === undefined ? null : <Announcement course={null} announcement={{ ...first, status }} body="" files={[]} pinnedUntil={null} manage={manage} />);

        expect(screen.getByText(text)).toBeDefined();
        expect(screen.queryByText(/^Read by/)).toBeNull();
    });
});

describe('the form of an announcement', () => {
    it('sends a planned, urgent announcement for one college', async () => {
        const send = post();
        await renderPage(<WriteAnnouncement />);

        type('Title', 'Exams moved');
        fireEvent.change(screen.getByLabelText('Part of the university'), { target: { value: '2' } });
        fireEvent.click(screen.getByLabelText('Students only'));
        fireEvent.click(screen.getByLabelText('Publish later'));
        type('Day and time', '2026-12-27T08:00');
        type('Keep at the top until', '2027-01-05');
        fireEvent.click(screen.getByLabelText(/^Urgent/));
        press('Plan');

        expect(send).toHaveBeenCalledWith(
            '/announcements',
            {
                title: 'Exams moved',
                body: '',
                audience: 'students',
                groupId: null,
                orgUnitId: 2,
                isUrgent: true,
                publish: 'later',
                publishAt: '2026-12-27T08:00',
                pinnedUntil: '2027-01-05',
                fileIds: [],
            },
            undefined,
        );
    });

    it('drops the planned time when it is published now', async () => {
        const send = post();
        await renderPage(<WriteAnnouncement />);

        fireEvent.click(screen.getByLabelText('Publish later'));
        type('Day and time', '2026-12-27T08:00');
        fireEvent.click(screen.getByLabelText('Publish now'));
        press('Publish');

        expect(send).toHaveBeenCalledWith('/announcements', expect.objectContaining({ publish: 'now', publishAt: null, pinnedUntil: null, orgUnitId: 1 }), undefined);
    });

    it('announces to one group of the course', async () => {
        const send = post();
        const form = {
            course,
            action: '/courses/1/announcements',
            backUrl: '/courses/1/announcements',
            status: null,
            values: { title: 'Lab moved', body: '', audience: 'everyone', groupId: null, orgUnitId: null, isUrgent: false, publish: 'now', publishAt: null, pinnedUntil: null },
            files: [],
            units: [],
            allowsUrgent: true,
            maxFileBytes: 1024,
            timeZone: 'Asia/Baghdad',
        } as const;
        const { unmount } = await renderPage(<AnnouncementForm {...form} groups={[]} />);
        expect(screen.queryByLabelText('One group')).toBeNull();
        unmount();

        await renderPage(<AnnouncementForm {...form} groups={[{ id: 4, name: 'Lab 1' }, { id: 5, name: 'Lab 2' }]} />);
        expect(screen.queryByLabelText('Group')).toBeNull();
        fireEvent.click(screen.getByLabelText('One group'));
        // Nothing is chosen for the teacher.
        expect(screen.getByLabelText<HTMLSelectElement>('Group').value).toBe('');
        type('Group', '5');
        press('Publish');
        expect(send).toHaveBeenLastCalledWith('/courses/1/announcements', expect.objectContaining({ audience: 'group', groupId: 5 }), undefined);

        fireEvent.click(screen.getByLabelText('Everyone'));
        press('Publish');
        expect(send).toHaveBeenLastCalledWith('/courses/1/announcements', expect.objectContaining({ audience: 'everyone', groupId: null }), undefined);
    });

    it('changes only the text and the pin once it is published', async () => {
        await renderPage(
            <AnnouncementForm
                course={course}
                action="/announcements/1"
                backUrl="/announcements/1"
                status="published"
                values={{ title: 'Exams moved', body: '<p>To Wednesday.</p>', audience: 'everyone', groupId: null, orgUnitId: null, isUrgent: false, publish: 'now', publishAt: null, pinnedUntil: null }}
                files={[]}
                groups={[]}
                units={[]}
                allowsUrgent
                maxFileBytes={1024}
                timeZone="Asia/Baghdad"
            />,
            { props: { errors: { isUrgent: 'Too many urgent announcements.' } } },
        );

        expect(screen.getByText('This is already published')).toBeDefined();
        expect(screen.queryByLabelText('Publish now')).toBeNull();
        expect(screen.queryByLabelText('Everyone')).toBeNull();
        expect(screen.getByRole('alert').textContent).toBe('Too many urgent announcements.');
        expect(button('Save')).toBeDefined();
    });
});

describe('discussions', () => {
    it.each([
        [true, 'Add one to a section, so that students can ask questions.'],
        [false, 'When your teacher adds one, it will appear here.'],
    ])('explains an empty course (may add: %s)', async (canAdd, text) => {
        await renderPage(<Discussions course={course} boards={[]} canAdd={canAdd} />);

        expect(screen.getByText(text)).toBeDefined();
    });

    it('lists topics with what is new, and marks everything as read', async () => {
        const send = put();
        await renderPage(<DiscussionBoard />);

        expect(screen.getByText('2 new')).toBeDefined();
        expect(screen.getByText('2 hours ago · Dr. Rezan Hassan')).toBeDefined();
        expect(screen.getByRole('link', { name: '2' }).getAttribute('href')).toBe('#discussions/7?page=2');
        press('Mark all as read');

        expect(send).toHaveBeenCalledWith('/discussions/7/read', {}, { preserveScroll: true });
    });

    it.each([
        [true, 'Start the first one.'],
        [false, 'New topics appear here.'],
    ])('explains an empty discussion (may start: %s)', async (canStart, text) => {
        const item = { id: 7, title: 'News', description: null, showDescription: false, isVisible: false };
        await renderPage(<Board course={course} item={item} mode="staff_threads" topics={[]} pages={onePage} canStart={canStart} editUrl={null} />);

        expect(screen.getByText(text)).toBeDefined();
        expect(screen.getByText(/^Only teachers and assistants start topics/)).toBeDefined();
    });

    it('sends a new discussion', async () => {
        const send = post();
        await renderPage(<NewDiscussion />);

        type('Title', 'Questions');
        fireEvent.click(screen.getByLabelText(/^Only teachers and assistants/));
        fireEvent.click(screen.getByLabelText('Show to students'));
        press('Save');

        expect(send).toHaveBeenCalledWith(
            '/sections/1/discussions',
            { details: { title: 'Questions', description: '', showDescription: false, isVisible: false }, mode: 'staff_threads' },
            undefined,
        );
    });

    it('sends a new topic', async () => {
        const send = post();
        await renderPage(<NewTopic />);

        type('Topic title', 'Which index?');
        press('Post');

        expect(send).toHaveBeenCalledWith('/discussions/7/topics', { title: 'Which index?', body: '', fileIds: [] }, { preserveScroll: true });
    });
});

describe('a topic', () => {
    it('goes to the first new reply and keeps the place of a removed one', async () => {
        const { container } = await renderPage(<DiscussionTopic />);

        expect(container.querySelector('#post-5')?.textContent).toContain('New');
        expect(scrollIntoView).toHaveBeenCalledOnce();
        expect(container.querySelector('#post-4')?.textContent).toContain('This post was removed.');
        expect(within(screen.getByRole('article', { name: 'Zana Ahmed' })).queryByRole('button')).toBeNull();
        expect(screen.getByText('Replying to Dr. Rezan Hassan')).toBeDefined();
        expect(screen.getByText('4 replies')).toBeDefined();
    });

    it('sends a reply to the topic, then closes the form', async () => {
        const send = post();
        await renderPage(<DiscussionTopic />);

        press('Write a reply');
        expect(screen.queryByRole('button', { name: 'Write a reply' })).toBeNull();
        press('Post');
        expect(send).toHaveBeenCalledWith('/topics/5/posts', { body: '', fileIds: [], replyTo: null }, expect.anything());
        accept(send.mock.calls[0]?.[2]);

        expect(button('Write a reply')).toBeDefined();
    });

    it('answers one reply right below it', async () => {
        const send = post();
        const { container } = await renderPage(<DiscussionTopic />);

        press('Reply to Dr. Rezan Hassan');
        expect(container.querySelector('#post-2 + div')?.textContent).toContain('Replying to Dr. Rezan Hassan');
        press('Post');
        expect(send).toHaveBeenCalledWith('/topics/5/posts', { body: '', fileIds: [], replyTo: 2 }, expect.anything());
        press('Cancel');

        expect(screen.queryByRole('button', { name: 'Post' })).toBeNull();
    });

    it('changes the first post together with the title', async () => {
        const send = post();
        const { container } = await renderPage(<DiscussionTopic />);
        const opening = within(screen.getAllByRole('article')[0] ?? container);

        fireEvent.click(opening.getByRole('button', { name: 'Actions for the post by Avin Mohammed' }));
        choose('Edit');
        type('Topic title', 'Speed or order?');
        press('Save');

        expect(send).toHaveBeenCalledWith('/posts/1', expect.objectContaining({ title: 'Speed or order?', fileIds: ['f1'] }), expect.anything());
        accept(send.mock.calls[0]?.[2]);
        await waitFor(() => {
            expect(screen.queryByLabelText('Topic title')).toBeNull();
        });
    });

    it('asks before it deletes a reply', async () => {
        const remove = vi.spyOn(router, 'delete').mockReturnValue(undefined);
        const { container } = await renderPage(<DiscussionTopic />);
        const own = within(screen.getAllByRole('article')[2] ?? container);

        fireEvent.click(own.getByRole('button', { name: 'Actions for the post by Avin Mohammed' }));
        choose('Delete');
        fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Delete' }));

        expect(remove).toHaveBeenCalledWith('/posts/3', { preserveScroll: true });
    });

    it('lets a teacher pin and lock it, and anyone stop following', async () => {
        const send = put();
        await renderPage(<DiscussionTopic />);

        press('Topic actions');
        choose('Pin to the top');
        press('Topic actions');
        choose('Lock the topic');
        press('Stop following');

        expect(send.mock.calls.map(([url, data]) => [url, data])).toEqual([
            ['/topics/5/pin', { pinned: true }],
            ['/topics/5/lock', { locked: true }],
            ['/topics/5/follow', { followed: false }],
        ]);
    });
});
