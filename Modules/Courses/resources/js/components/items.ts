import type { Format } from '@/i18n';
import { isIconName, type IconName } from '@/ui';

import type { ItemType, OutlineItem } from './types';
import type { CourseWords } from './words';

export function typeIcon(types: readonly ItemType[], key: string): IconName {
    const icon = types.find((type) => type.key === key)?.icon ?? '';

    return isIconName(icon) ? icon : 'file';
}

/** The line under an item: "PDF · 3.9 MB", or "Quiz · Opens Tue 22 Dec, 10:00 · 20 points". */
export function itemMeta(item: OutlineItem, types: readonly ItemType[], t: CourseWords, format: Format): string {
    const { fileType, sizeBytes, host, opensAt, dueAt, closesAt, points } = item.facts;

    return [
        fileType ?? types.find((type) => type.key === item.type)?.label,
        sizeBytes === null ? null : format.fileSize(sizeBytes),
        host,
        opensAt === null ? null : t('courses.opens', { date: format.deadline(opensAt) }),
        dueAt === null ? null : t('courses.due', { date: format.deadline(dueAt) }),
        closesAt === null ? null : t('courses.closes', { date: format.deadline(closesAt) }),
        points === null ? null : t.plural('ui.points', points),
    ]
        .filter((part) => part !== null && part !== undefined && part !== '')
        .join(' · ');
}
