import type { ReactNode } from 'react';

import { useLocale, type Locale } from '@/i18n';
import type { CourseHeader, UploadedFile } from '@/ui';

import type { Announcement as AnnouncementInfo, Person, Post, TopicRow } from '../../../Modules/Communication/resources/js/components/types';
import Announcement from '../../../Modules/Communication/resources/js/pages/Announcement';
import AnnouncementForm from '../../../Modules/Communication/resources/js/pages/AnnouncementForm';
import Announcements from '../../../Modules/Communication/resources/js/pages/Announcements';
import Board from '../../../Modules/Communication/resources/js/pages/Board';
import BoardForm from '../../../Modules/Communication/resources/js/pages/BoardForm';
import CourseAnnouncements from '../../../Modules/Communication/resources/js/pages/CourseAnnouncements';
import Discussions from '../../../Modules/Communication/resources/js/pages/Discussions';
import Topic from '../../../Modules/Communication/resources/js/pages/Topic';
import TopicForm from '../../../Modules/Communication/resources/js/pages/TopicForm';
import { sample, type TextKey } from '../text';

const megabyte = 1_048_576;
const maxFileBytes = 10 * megabyte;
const file: UploadedFile = { id: 'f1', name: 'exam-rooms.pdf', sizeBytes: 0.3 * megabyte, mimeType: 'application/pdf', canPreview: true, url: '/files/f1' };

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
            { key: 'announcements', label: sample(locale, 'announcements'), url: '/courses/1/announcements' },
            { key: 'discussions', label: sample(locale, 'discussions'), url: '/courses/1/discussions' },
            { key: 'members', label: sample(locale, 'participants'), url: '/members' },
        ],
    };
}

function person(locale: Locale, key: TextKey): Person {
    const name = sample(locale, key);

    return { id: name.length, name, initials: name.replace(/^\S+\. /, '').charAt(0) };
}

function announcement(locale: Locale, changes: Partial<AnnouncementInfo> = {}): AnnouncementInfo {
    return {
        id: 1,
        title: sample(locale, 'movedTitle'),
        excerpt: sample(locale, 'movedText'),
        place: null,
        author: person(locale, 'rezan'),
        audience: 'everyone',
        group: null,
        status: 'published',
        isUrgent: false,
        isPinned: false,
        isRead: true,
        publishedAt: '2026-12-22T19:50:00+03:00',
        editedAt: null,
        url: '/announcement',
        ...changes,
    };
}

export function sampleFeed(locale: Locale): readonly AnnouncementInfo[] {
    return [
        announcement(locale, {
            title: sample(locale, 'closedTitle'),
            excerpt: sample(locale, 'closedText'),
            place: sample(locale, 'university'),
            author: person(locale, 'hana'),
            isUrgent: true,
            isRead: false,
        }),
        announcement(locale, { id: 2, place: 'CS 301', isPinned: true, publishedAt: '2026-12-19T09:00:00+03:00' }),
        announcement(locale, { id: 3, title: sample(locale, 'slides'), excerpt: sample(locale, 'readingText'), place: 'CS 301', publishedAt: '2026-11-30T09:00:00+03:00' }),
    ];
}

export function EveryAnnouncement(): ReactNode {
    const { locale } = useLocale();

    return <Announcements announcements={sampleFeed(locale)} pages={{ page: 1, perPage: 20, total: 3 }} notPublished={[]} createUrl={null} />;
}

export function NewsOfCourse(): ReactNode {
    const { locale } = useLocale();

    return (
        <CourseAnnouncements
            course={header(locale)}
            announcements={[announcement(locale, { isPinned: true }), announcement(locale, { id: 2, title: sample(locale, 'slides'), excerpt: sample(locale, 'readingText'), audience: 'staff' })]}
            pages={{ page: 1, perPage: 20, total: 42 }}
            notPublished={[
                announcement(locale, { id: 3, title: sample(locale, 'reading'), excerpt: sample(locale, 'readingText'), audience: 'group', group: sample(locale, 'lab1'), status: 'scheduled', publishedAt: '2026-12-27T08:00:00+03:00' }),
                announcement(locale, { id: 4, title: sample(locale, 'video'), excerpt: sample(locale, 'readingText'), status: 'draft', publishedAt: null }),
            ]}
            createUrl="/announcement-form"
        />
    );
}

export function ReadAnnouncement(): ReactNode {
    const { locale } = useLocale();

    return (
        <Announcement
            course={header(locale)}
            announcement={announcement(locale, { isPinned: true, editedAt: '2026-12-22T20:10:00+03:00' })}
            body={`<p>${sample(locale, 'movedText')}</p>`}
            files={[file]}
            pinnedUntil="2027-01-05T23:59:59+03:00"
            manage={{ editUrl: '/announcement-form', action: '/announcements/1', readBy: 31 }}
        />
    );
}

export function WriteAnnouncement(): ReactNode {
    const { locale } = useLocale();

    return (
        <AnnouncementForm
            course={null}
            action="/announcements"
            backUrl="/announcements"
            status={null}
            values={{ title: '', body: '', audience: 'everyone', groupId: null, orgUnitId: null, isUrgent: false, publish: 'now', publishAt: null, pinnedUntil: null }}
            files={[]}
            groups={[]}
            units={[
                { id: 1, name: sample(locale, 'university'), depth: 0 },
                { id: 2, name: sample(locale, 'science'), depth: 1 },
                { id: 3, name: sample(locale, 'computing'), depth: 2 },
            ]}
            allowsUrgent
            maxFileBytes={maxFileBytes}
            timeZone="Asia/Baghdad"
        />
    );
}

export function DiscussionList(): ReactNode {
    const { locale } = useLocale();

    return (
        <Discussions
            course={header(locale)}
            canAdd
            boards={[
                { id: 7, title: sample(locale, 'questionsBoard'), isVisible: true, topics: 12, newPosts: 3, lastPostAt: '2026-12-22T19:50:00+03:00', url: '/discussions/7' },
                { id: 8, title: sample(locale, 'projectBoard'), isVisible: false, topics: 0, newPosts: 0, lastPostAt: null, url: '/discussions/8' },
            ]}
        />
    );
}

function topic(locale: Locale, changes: Partial<TopicRow> = {}): TopicRow {
    return {
        id: 5,
        title: sample(locale, 'speedTopic'),
        author: person(locale, 'avin'),
        replies: 2,
        newPosts: 0,
        lastPostAt: '2026-12-22T19:50:00+03:00',
        lastPostBy: person(locale, 'rezan'),
        isPinned: false,
        isLocked: false,
        url: '/topics/5',
        ...changes,
    };
}

export function DiscussionBoard(): ReactNode {
    const { locale } = useLocale();

    return (
        <Board
            course={header(locale)}
            item={{ id: 7, title: sample(locale, 'questionsBoard'), description: `<p>${sample(locale, 'readingText')}</p>`, showDescription: false, isVisible: true }}
            mode="open"
            topics={[
                topic(locale, { id: 6, title: sample(locale, 'reading'), author: person(locale, 'rezan'), isPinned: true, isLocked: true, replies: 0, lastPostAt: '2026-10-04T09:00:00+03:00' }),
                topic(locale, { newPosts: 2 }),
                topic(locale, { id: 7, title: sample(locale, 'reportTopic'), author: person(locale, 'zana'), replies: 14, lastPostAt: '2026-12-20T12:00:00+03:00', lastPostBy: null }),
            ]}
            pages={{ page: 1, perPage: 25, total: 60 }}
            canStart
            editUrl="/discussion-form"
        />
    );
}

export function samplePost(locale: Locale, changes: Partial<Post> = {}): Post {
    return {
        id: 1,
        author: person(locale, 'avin'),
        isTeacher: false,
        body: `<p>${sample(locale, 'postText')}</p>`,
        files: [],
        createdAt: '2026-12-22T17:50:00+03:00',
        editedAt: null,
        replyTo: null,
        isNew: false,
        canEdit: true,
        canDelete: false,
        ...changes,
    };
}

export function DiscussionTopic(): ReactNode {
    const { locale } = useLocale();

    return (
        <Topic
            course={header(locale)}
            board={{ title: sample(locale, 'questionsBoard'), url: '/discussions/7' }}
            topic={{ id: 5, title: sample(locale, 'speedTopic'), isPinned: false, isLocked: false, isFollowed: true }}
            opening={samplePost(locale, { files: [file] })}
            replies={[
                samplePost(locale, { id: 2, author: person(locale, 'rezan'), isTeacher: true, body: `<p>${sample(locale, 'replyText')}</p>`, canEdit: false, editedAt: '2026-12-22T18:10:00+03:00' }),
                samplePost(locale, {
                    id: 3,
                    body: `<p>${sample(locale, 'thanksText')}</p>`,
                    canDelete: true,
                    createdAt: '2026-12-22T21:40:00+03:00',
                    replyTo: { id: 2, author: sample(locale, 'rezan'), excerpt: sample(locale, 'replyText') },
                }),
                samplePost(locale, { id: 4, author: person(locale, 'zana'), body: null, canEdit: false, createdAt: '2026-12-22T21:50:00+03:00' }),
                samplePost(locale, {
                    id: 5,
                    author: person(locale, 'lana'),
                    body: `<p>${sample(locale, 'thanksText')}</p>`,
                    canEdit: false,
                    isNew: true,
                    createdAt: '2026-12-22T21:58:30+03:00',
                    replyTo: { id: 4, author: sample(locale, 'zana'), excerpt: null },
                }),
            ]}
            pages={{ page: 1, perPage: 50, total: 4 }}
            canReply
            canModerate
            maxFileBytes={maxFileBytes}
        />
    );
}

export function NewDiscussion(): ReactNode {
    const { locale } = useLocale();

    return <BoardForm course={header(locale)} item={null} mode="open" action="/sections/1/discussions" />;
}

export function NewTopic(): ReactNode {
    const { locale } = useLocale();

    return <TopicForm course={header(locale)} board={{ title: sample(locale, 'questionsBoard'), url: '/discussions/7' }} action="/discussions/7/topics" maxFileBytes={maxFileBytes} />;
}
