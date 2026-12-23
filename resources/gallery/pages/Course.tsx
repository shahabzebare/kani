import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { useAppearance } from '@/shell';
import { AvatarStack, Breadcrumbs, CourseOutline, PageHeader, Stack, Tabs, type CourseSection } from '@/ui';

import { useSample } from '../text';
import { Discussion } from './Discussion';

export function Course(): ReactNode {
    const s = useSample();
    const { date, deadline, fileSize } = useFormat();
    const { style } = useAppearance();

    const sections: readonly CourseSection[] = [
        {
            key: '11',
            number: '11',
            title: s('week11'),
            meta: s('threeDone'),
            open: false,
            activities: [{ key: 'slides', href: '/course', icon: 'file', title: s('slides'), meta: `PDF · ${fileSize(3_900_000)}`, status: 'done' }],
        },
        {
            key: '12',
            number: '12',
            title: s('week12'),
            meta: s('twoDone'),
            open: true,
            current: true,
            activities: [
                { key: 'slides', href: '/course', icon: 'file', title: s('slides'), meta: `PDF · ${fileSize(4_400_000)}`, status: 'done' },
                { key: 'video', href: '/course', icon: 'message', title: s('video'), meta: s('minutes18'), status: 'done' },
                { key: 'quiz', href: '/quiz', icon: 'clock', title: s('quiz4'), meta: `${s('opens')} ${deadline('2026-12-22T10:00:00+03:00')}`, status: 'due_soon' },
                { key: 'assignment', href: '/course', icon: 'upload', title: s('assignment4'), meta: `${s('due')} ${deadline('2027-01-03T23:59:00+03:00')}`, status: 'new' },
            ],
        },
        { key: '13', number: '13', title: s('week13'), meta: `${s('opens')} ${date('2026-12-27T08:00:00+03:00')}`, open: false, activities: [] },
    ];

    const people = [
        { name: s('avin'), initials: 'A' },
        { name: s('zana'), initials: 'Z' },
        { name: s('lana'), initials: 'L' },
    ];

    return (
        <Stack>
            <Breadcrumbs trail={[{ label: s('courses'), href: '/dashboard' }]} current={s('databases')} />
            <PageHeader title={s('databases')} meta={`${s('rezan')} · ${s('college')}`} actions={<AvatarStack label={s('participants')} people={people} total={46} />} />
            <Tabs
                label={s('databases')}
                items={[
                    { key: 'content', label: s('content'), panel: <CourseOutline sections={sections} look={style} /> },
                    { key: 'discussions', label: s('discussions'), panel: <Discussion /> },
                ]}
            />
        </Stack>
    );
}
