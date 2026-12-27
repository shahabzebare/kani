import type { ComponentProps, ReactNode } from 'react';

import { useLocale, type Locale } from '@/i18n';
import type { CourseHeader } from '@/ui';

import type { ContentItem, CourseCardInfo, CoursePageProps, OrgUnit, OutlineItem, Term } from '../../../Modules/Courses/resources/js/components/types';
import AllCourses from '../../../Modules/Courses/resources/js/pages/AllCourses';
import CoursePage from '../../../Modules/Courses/resources/js/pages/Course';
import CourseCreate from '../../../Modules/Courses/resources/js/pages/CourseCreate';
import CourseSettings from '../../../Modules/Courses/resources/js/pages/CourseSettings';
import FileForm from '../../../Modules/Courses/resources/js/pages/FileForm';
import FileItem from '../../../Modules/Courses/resources/js/pages/FileItem';
import Groups from '../../../Modules/Courses/resources/js/pages/Groups';
import LinkForm from '../../../Modules/Courses/resources/js/pages/LinkForm';
import Members from '../../../Modules/Courses/resources/js/pages/Members';
import MyCourses from '../../../Modules/Courses/resources/js/pages/MyCourses';
import PageForm from '../../../Modules/Courses/resources/js/pages/PageForm';
import PageItem from '../../../Modules/Courses/resources/js/pages/PageItem';
import RecycleBin from '../../../Modules/Courses/resources/js/pages/RecycleBin';
import Terms from '../../../Modules/Courses/resources/js/pages/Terms';
import VideoForm from '../../../Modules/Courses/resources/js/pages/VideoForm';
import VideoItem from '../../../Modules/Courses/resources/js/pages/VideoItem';
import { groupPicker, sample } from '../text';

const today = '2026-12-22';
const megabyte = 1_048_576;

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

type SampleItem = Pick<OutlineItem, 'id' | 'type' | 'title' | 'url'> & Partial<Pick<OutlineItem, 'description' | 'isVisible'>> & { readonly facts?: Partial<OutlineItem['facts']> };

function item({ facts, ...given }: SampleItem): OutlineItem {
    return {
        description: null,
        isVisible: true,
        editUrl: '/page-form',
        ...given,
        facts: { fileType: null, sizeBytes: null, host: null, target: null, opensAt: null, dueAt: null, closesAt: null, points: null, ...facts },
    };
}

export function coursePage(locale: Locale): Omit<CoursePageProps, 'mode'> {
    const s = (key: Parameters<typeof sample>[1]): string => sample(locale, key);
    const section = { summary: null, isVisible: true };

    return {
        course: header(locale),
        altTitle: null,
        summary: null,
        notices: [{ title: s('movedTitle'), text: s('movedText'), url: '/announcement', isNew: true, isUrgent: false }],
        highlightedSectionId: null,
        startsOn: '2026-10-04',
        today,
        people: { teachers: [s('rezan')], students: 46 },
        canEdit: true,
        seesHidden: true,
        types: [
            { key: 'page', label: s('typePage'), icon: 'page', group: 'resource', description: s('readingText') },
            { key: 'file', label: s('typeFile'), icon: 'file', group: 'resource', description: 'PDF, PPTX, DOCX' },
            { key: 'link', label: s('typeLink'), icon: 'link', group: 'resource', description: 'https://' },
            { key: 'video', label: 'YouTube', icon: 'video', group: 'resource', description: 'youtube.com' },
        ],
        sections: [
            {
                ...section,
                id: 1,
                number: 0,
                title: null,
                items: [item({ id: 1, type: 'page', title: s('reading'), url: '/page' })],
            },
            {
                ...section,
                id: 11,
                number: 11,
                title: s('dependencies'),
                items: [item({ id: 2, type: 'file', title: s('slides'), url: '/file', facts: { fileType: 'PDF', sizeBytes: 3.7 * megabyte } })],
            },
            {
                ...section,
                id: 12,
                number: 12,
                title: s('normalization'),
                items: [
                    item({ id: 3, type: 'file', title: s('slides'), url: '/file', facts: { fileType: 'PDF', sizeBytes: 4.2 * megabyte } }),
                    item({ id: 4, type: 'video', title: s('video'), url: '/video' }),
                    item({
                        id: 5,
                        type: 'link',
                        title: 'PostgreSQL',
                        url: 'https://www.postgresql.org/docs/',
                        description: `<p>${s('readingText')}</p>`,
                        facts: { host: 'postgresql.org', target: 'new_tab' },
                    }),
                ],
            },
            { ...section, id: 13, number: 13, title: null, isVisible: false, items: [item({ id: 6, type: 'file', title: s('assignment4'), url: '/file', isVisible: false, facts: { fileType: 'DOCX', sizeBytes: 81_000 } })] },
        ],
    };
}

function contentItem(title: string): ContentItem {
    return { id: 1, title, description: null, showDescription: false, isVisible: true, updatedAt: '2026-12-19T14:10:00+03:00' };
}

function terms(locale: Locale): readonly Term[] {
    const name = sample(locale, 'autumn');

    return [{ id: 1, name, names: { [locale]: name }, startsOn: '2026-10-04', endsOn: '2027-01-21', courseCount: 3 }];
}

function units(locale: Locale): readonly OrgUnit[] {
    return [
        { id: 1, code: 'UNI', name: sample(locale, 'university'), depth: 0 },
        { id: 2, code: 'SCI', name: sample(locale, 'science'), depth: 1 },
        { id: 3, code: 'CS', name: sample(locale, 'computing'), depth: 2 },
    ];
}

function cards(locale: Locale): readonly CourseCardInfo[] {
    const shared = { url: '/course', term: sample(locale, 'autumn'), orgUnit: sample(locale, 'computing'), isVisible: true, isArchived: false, role: null };

    return [
        { ...shared, id: 1, code: 'CS 301', title: sample(locale, 'databases'), teachers: [sample(locale, 'rezan')] },
        { ...shared, id: 2, code: 'CS 305', title: sample(locale, 'networks'), teachers: [sample(locale, 'karwan')] },
        { ...shared, id: 3, code: 'CS 320', title: sample(locale, 'web'), teachers: [sample(locale, 'dilshad')], isVisible: false },
        { ...shared, id: 4, code: 'MATH 210', title: sample(locale, 'algebra'), teachers: [sample(locale, 'hana')], isArchived: true },
    ];
}

const file = { id: 'a', name: 'normalization.pdf', sizeBytes: 4.2 * megabyte, mimeType: 'application/pdf', canPreview: true, url: '/file' };

export function Course(): ReactNode {
    return <CoursePage {...coursePage(useLocale().locale)} mode="view" />;
}

export function CourseEditing(): ReactNode {
    return <CoursePage {...coursePage(useLocale().locale)} mode="edit" />;
}

export function OwnCourses(): ReactNode {
    return <MyCourses courses={cards(useLocale().locale)} pages={{ page: 1, perPage: 24, total: 4 }} search={null} />;
}

export function EveryCourse(): ReactNode {
    const { locale } = useLocale();

    return (
        <AllCourses
            canCreate
            courses={cards(locale)}
            pages={{ page: 1, perPage: 50, total: 4 }}
            filter={{ search: null, unit: null, term: null, status: 'current' }}
            units={units(locale)}
            terms={terms(locale)}
        />
    );
}

export function NewCourse(): ReactNode {
    const { locale } = useLocale();

    return <CourseCreate units={units(locale)} terms={terms(locale)} today={today} sectionsInTerm={16} sectionsWithoutTerm={4} />;
}

export function EditCourseSettings(): ReactNode {
    const { locale } = useLocale();

    return (
        <CourseSettings
            canPlace
            canArchive
            course={header(locale)}
            units={units(locale)}
            terms={terms(locale)}
            settings={{
                title: sample(locale, 'databases'),
                altTitle: null,
                code: 'CS 301',
                orgUnitId: 3,
                termId: 1,
                summary: null,
                startsOn: '2026-10-04',
                endsOn: '2027-01-21',
                isVisible: true,
                showWeekDates: true,
                hiddenSections: 'collapsed',
            }}
        />
    );
}

type MemberSample = ComponentProps<typeof Members>['members'][number];

function membersPage(locale: Locale): ComponentProps<typeof Members> {
    const member = (id: number, key: 'rezan' | 'avin' | 'zana' | 'lana'): MemberSample => {
        const name = sample(locale, key);
        const isTeacher = key === 'rezan';

        return {
            id,
            name,
            initials: name.slice(0, 1),
            role: isTeacher ? 'teacher' : 'student',
            isSuspended: key === 'lana',
            username: key,
            studentNumber: isTeacher ? null : `2026100${id}`,
            lastAccessedAt: key === 'zana' ? null : '2026-12-21T19:30:00+03:00',
            groups: key === 'zana' ? [] : [sample(locale, key === 'lana' ? 'lab2' : 'lab1')],
            canManage: !isTeacher,
        };
    };

    return {
        showsIdentity: true,
        course: header(locale),
        members: [member(1, 'avin'), member(2, 'lana'), member(3, 'rezan'), member(4, 'zana')],
        pages: { page: 1, perPage: 50, total: 4 },
        filter: { search: null, role: null },
        counts: { teacher: 1, assistant: 0, student: 3, viewer: 0 },
        groups: groupPicker(locale),
        groupsUrl: '/groups',
        roles: ['student', 'assistant'],
        activationUrl: '/activation-form',
    };
}

export function CourseMembers(): ReactNode {
    return <Members {...membersPage(useLocale().locale)} />;
}

/** One group, with the people who could join it. */
export function GroupMembers(): ReactNode {
    const { locale } = useLocale();
    const page = membersPage(locale);
    const candidate = (id: number, key: 'zana' | 'lana' | 'dilshad', hasGroup: boolean): NonNullable<typeof page.candidates>[number] => {
        const name = sample(locale, key);

        return { id, name, initials: name.slice(0, 1), role: key === 'dilshad' ? 'assistant' : 'student', username: key, studentNumber: key === 'dilshad' ? null : `2026100${id}`, hasGroup };
    };

    return (
        <Members
            {...page}
            members={page.members.filter(({ groups }) => groups.includes(sample(locale, 'lab1')))}
            counts={{ teacher: 1, assistant: 0, student: 1, viewer: 0 }}
            groups={{ ...page.groups, selected: 1 }}
            candidates={[candidate(5, 'dilshad', false), candidate(2, 'lana', true), candidate(4, 'zana', false)]}
        />
    );
}

export function CourseGroups(): ReactNode {
    const { locale } = useLocale();

    return (
        <Groups
            canManage
            course={header(locale)}
            withoutGroup={3}
            groups={[
                { id: 1, name: sample(locale, 'lab1'), students: 22, staff: [sample(locale, 'rezan')] },
                { id: 2, name: sample(locale, 'lab2'), students: 21, staff: [] },
            ]}
        />
    );
}

export function CourseBin(): ReactNode {
    const { locale } = useLocale();
    const dates = { deletedAt: '2026-12-20T10:00:00+03:00', goneAt: '2026-12-27T10:00:00+03:00' };

    return (
        <RecycleBin
            course={header(locale)}
            days={7}
            entries={[
                { ...dates, id: 1, isSection: true, title: sample(locale, 'week13'), icon: 'courses', itemCount: 2 },
                { ...dates, id: 2, isSection: false, title: sample(locale, 'slides'), icon: 'file', itemCount: 0 },
            ]}
        />
    );
}

export function TermList(): ReactNode {
    return <Terms terms={terms(useLocale().locale)} pages={{ page: 1, perPage: 50, total: 1 }} />;
}

export function ReadPage(): ReactNode {
    const { locale } = useLocale();

    return <PageItem course={header(locale)} item={contentItem(sample(locale, 'reading'))} editUrl="/page-form" body={`<p>${sample(locale, 'readingText')}</p>`} showLastModified />;
}

export function WritePage(): ReactNode {
    const { locale } = useLocale();

    return <PageForm course={header(locale)} item={contentItem(sample(locale, 'reading'))} action="/page" body={`<p>${sample(locale, 'readingText')}</p>`} />;
}

export function OpenFile(): ReactNode {
    const { locale } = useLocale();

    return <FileItem course={header(locale)} item={contentItem(sample(locale, 'slides'))} editUrl="/file-form" file={file} />;
}

export function AddFiles(): ReactNode {
    return <FileForm course={header(useLocale().locale)} item={null} action="/course" maxBytes={100 * megabyte} />;
}

export function AddLink(): ReactNode {
    return <LinkForm course={header(useLocale().locale)} item={null} action="/course" />;
}

export function WatchVideo(): ReactNode {
    const { locale } = useLocale();

    return <VideoItem course={header(locale)} item={contentItem(sample(locale, 'video'))} editUrl="/video-form" videoId="dQw4w9WgXcQ" startSeconds={0} />;
}

export function AddVideo(): ReactNode {
    return <VideoForm course={header(useLocale().locale)} item={null} action="/course" />;
}
