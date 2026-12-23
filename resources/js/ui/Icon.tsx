import type { ReactNode } from 'react';

import { cx } from '@/lib/cx';

import './icon.css';

/** 24px grid, 1.75px stroke, no fills. Draw new icons to the same rules. */
const paths = {
    home: 'M4 10.5 12 4l8 6.5V19a1 1 0 0 1-1 1h-4.5v-5.5h-5V20H5a1 1 0 0 1-1-1z',
    courses: 'M12 6.5C9.6 5 6.6 4.8 4 5.6V19c2.6-.8 5.6-.6 8 .9 2.4-1.5 5.4-1.7 8-.9V5.6c-2.6-.8-5.6-.6-8 .9zM12 6.5v13.4',
    calendar: 'M4.5 6.5h15v13h-15zM4.5 10.5h15M8.5 4v4M15.5 4v4',
    grades: 'M5 20v-7M12 20V5M19 20V10M3 20h18',
    bell: 'M6.5 16.5v-5a5.5 5.5 0 0 1 11 0v5l1.5 2h-14zM10 20.5a2 2 0 0 0 4 0',
    users: 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM3 20c.5-3.5 3-5.5 6-5.5s5.5 2 6 5.5M16 4.6a3.5 3.5 0 0 1 0 6.3M18.5 14.8c1.5.8 2.4 2.5 2.5 5.2',
    settings: 'M4 7h9M17 7h3M15 5v4M4 17h3M11 17h9M9 15v4',
    search: 'M10.5 17a6.5 6.5 0 1 0 0-13 6.5 6.5 0 0 0 0 13zM15.5 15.5 20 20',
    upload: 'M12 15V4.5M7.5 9 12 4.5 16.5 9M4.5 15v4.5h15V15',
    download: 'M12 4.5V15M7.5 10.5 12 15l4.5-4.5M4.5 15v4.5h15V15',
    flag: 'M5.5 21V4M5.5 4.5h11l-2 4 2 4h-11',
    clock: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7.5V12l3 2',
    check: 'M5 12.5 9.5 17 19 7.5',
    info: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 11v5.5M12 7.75v.01',
    warning: 'M12 4 21.5 20h-19zM12 10v4.5M12 17.25v.01',
    error: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM9 9l6 6M15 9l-6 6',
    sparkle: 'M12 3.5c.9 4.3 3.2 6.6 7.5 7.5-4.3.9-6.6 3.2-7.5 7.5-.9-4.3-3.2-6.6-7.5-7.5 4.3-.9 6.6-3.2 7.5-7.5z',
    'chevron-forward': 'M9.5 6l6 6-6 6',
    'chevron-back': 'M14.5 6l-6 6 6 6',
    'chevron-down': 'M6 9.5l6 6 6-6',
    'arrow-back': 'M19 12H5M11 6l-6 6 6 6',
    close: 'M6 6l12 12M18 6 6 18',
    plus: 'M12 5v14M5 12h14',
    more: 'M5 12a1 1 0 1 0 2 0 1 1 0 0 0-2 0zM11 12a1 1 0 1 0 2 0 1 1 0 0 0-2 0zM17 12a1 1 0 1 0 2 0 1 1 0 0 0-2 0z',
    menu: 'M4 7h16M4 12h16M4 17h16',
    file: 'M6.5 3.5h7l4 4v13h-11zM13.5 3.5v4h4M9 12.5h6M9 16h6',
    page: 'M5 4.5h14v15H5zM8.5 9h7M8.5 12.5h7M8.5 16h4',
    link: 'M10 14l4-4M8.5 11.5l-2 2a3 3 0 0 0 4.2 4.2l2-2M15.5 12.5l2-2a3 3 0 0 0-4.2-4.2l-2 2',
    video: 'M4 5.5h16v13H4zM10.5 9v6l4.5-3z',
    external: 'M14 5h5v5M19 5l-8 8M17 13.5V19H5V7h5.5',
    lock: 'M6.5 10.5h11v9h-11zM9 10.5V8a3 3 0 0 1 6 0v2.5',
    edit: 'M15 5l4 4L9 19H5v-4z',
    copy: 'M9 9h10.5v10.5H9zM6 15H4.5V4.5H15V6',
    trash: 'M5 7h14M10 7V4.5h4V7M7 7l1 12.5h8L17 7M10.5 10.5v5.5M13.5 10.5v5.5',
    move: 'M8 5v14M8 5 5 8M8 5l3 3M16 19V5M16 19l-3-3M16 19l3-3',
    handle: 'M9 6v.01M15 6v.01M9 12v.01M15 12v.01M9 18v.01M15 18v.01',
    image: 'M4 5h16v14H4zM8.5 10.5a1.25 1.25 0 1 0 0-2.5 1.25 1.25 0 0 0 0 2.5zM4.5 17.5l5-5 3.5 3.5 2.5-2.5 4 4',
    table: 'M4 5h16v14H4zM4 10h16M4 14.5h16M10 5v14',
    bold: 'M8 5h5a3.5 3.5 0 0 1 0 7H8zM8 12h6a3.5 3.5 0 0 1 0 7H8z',
    italic: 'M11 5h6M7 19h6M14 5l-4 14',
    heading: 'M6 5v14M18 5v14M6 12h12',
    list: 'M9 6.5h11M9 12h11M9 17.5h11M5 6.5v.01M5 12v.01M5 17.5v.01',
    numbers: 'M10 6.5h10M10 12h10M10 17.5h10M4.5 5.5 6 4.5V10M4.5 14.5c.5-1 2.5-1 2.5.5 0 1-2.5 2-2.5 3.5H7',
    quote: 'M5 17V11a4 4 0 0 1 4-4M5 12h5v5H5zM14 17V11a4 4 0 0 1 4-4M14 12h5v5h-5z',
    key: 'M8 19.5a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM10.9 12.6 19.5 4M16 7.5l2.5 2.5M13.5 10l2 2',
    building: 'M5.5 20V4.5h13V20M3.5 20h17M9.5 8.5h1M13.5 8.5h1M9.5 12h1M13.5 12h1M10.5 20v-4h3v4',
    message: 'M4.5 5.5h15v10h-8l-4 3.5v-3.5h-3z',
    megaphone: 'M4.5 10v4h3l7 4V6l-7 4zM18 9.5a3.5 3.5 0 0 1 0 5',
} as const;

export type IconName = keyof typeof paths;

/** These point along the reading direction, so they flip in right-to-left pages. */
const directional: ReadonlySet<IconName> = new Set<IconName>(['chevron-forward', 'chevron-back', 'arrow-back']);

export function isIconName(value: string): value is IconName {
    return Object.hasOwn(paths, value);
}

interface IconProps {
    readonly name: IconName;
    readonly size?: 'sm' | 'md';
}

/** Always decorative: the text or aria-label beside it carries the meaning. */
export function Icon({ name, size = 'md' }: IconProps): ReactNode {
    return (
        <svg
            className={cx('k-icon', size === 'sm' && 'k-icon--sm', directional.has(name) && 'k-icon--directional')}
            viewBox="0 0 24 24"
            aria-hidden="true"
        >
            <path d={paths[name]} />
        </svg>
    );
}
