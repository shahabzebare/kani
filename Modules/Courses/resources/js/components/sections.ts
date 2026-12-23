import { useFormat, type Format } from '@/i18n';

import type { CoursePageProps, OutlineSection } from './types';
import { useCourseT, type CourseWords } from './words';

const dayLength = 86_400_000;

/** Noon, so that the day stays the same in every time zone a university may use. */
function dayTime(day: string): number {
    return Date.parse(`${day}T12:00:00Z`);
}

/** The section students are at now: the one a teacher marked, or else the week that has today in it. */
export function currentSectionId({
    sections,
    highlightedSectionId,
    startsOn,
    today,
}: Pick<CoursePageProps, 'sections' | 'highlightedSectionId' | 'startsOn' | 'today'>): number | null {
    if (highlightedSectionId !== null) {
        return highlightedSectionId;
    }

    if (startsOn === null) {
        return null;
    }

    const week = Math.floor((dayTime(today) - dayTime(startsOn)) / dayLength / 7) + 1;

    return sections.find(({ number }) => number > 0 && number === week)?.id ?? null;
}

export interface SectionNames {
    /** The teacher's title, or "Week 3". */
    readonly title: (section: Pick<OutlineSection, 'number' | 'title'>) => string;
    /** "4 Oct to 10 Oct", or null when the course doesn't show weeks. */
    readonly dates: (section: Pick<OutlineSection, 'number'>) => string | null;
}

function shortDate(time: number, { dayTile }: Format): string {
    const { day, month } = dayTile(time);

    return `${Number(day)} ${month}`;
}

export function sectionNames(t: CourseWords, format: Format, startsOn: string | null): SectionNames {
    return {
        title: ({ number, title }) => {
            if (title !== null && title !== '') {
                return title;
            }

            if (number === 0) {
                return t('courses.general');
            }

            return t(startsOn === null ? 'courses.section_n' : 'courses.week_n', { number });
        },
        dates: ({ number }) => {
            if (startsOn === null || number === 0) {
                return null;
            }

            const from = dayTime(startsOn) + (number - 1) * 7 * dayLength;

            return t('courses.dates', { from: shortDate(from, format), to: shortDate(from + 6 * dayLength, format) });
        },
    };
}

export function useSectionNames(startsOn: string | null): SectionNames {
    return sectionNames(useCourseT(), useFormat(), startsOn);
}
