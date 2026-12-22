import type { ReactNode } from 'react';

import { useFormat, useT } from '@/i18n';
import { cx } from '@/lib/cx';

import { AppLink } from './AppLink';
import { StatusBadge, type Status } from './Badge';
import { Icon, type IconName } from './Icon';
import { cssVars } from './Layout';
import { ProgressBar } from './Progress';

import './course.css';

export interface CourseSummary {
    readonly href: string;
    /** "CS 301" */
    readonly code: string;
    readonly title: string;
    readonly teacher: string;
    /** 0 to 1. */
    readonly progress: number;
    /** The nearest deadline in words. */
    readonly next?: string;
    readonly nextStatus?: Status;
    /** Stays the same for the whole term. */
    readonly band: 1 | 2 | 3 | 4 | 5;
}

/** Modern dashboard tile. The whole card is one link. */
export function CourseCard({ course }: { readonly course: CourseSummary }): ReactNode {
    const t = useT();
    const { percent } = useFormat();

    return (
        <AppLink className="k-course" href={course.href} style={cssVars({ '--k-band': `var(--data-${course.band})` })}>
            <span className="k-course__band">
                <bdi dir="ltr">{course.code}</bdi>
            </span>
            <span className="k-course__body">
                <span className="k-course__title">{course.title}</span>
                <span className="k-course__meta">{course.teacher}</span>
                {course.nextStatus === undefined ? null : <StatusBadge status={course.nextStatus} />}
                <ProgressBar label={t('ui.course_progress', { course: course.title })} value={course.progress} />
                <span className="k-course__meta">
                    {course.next === undefined ? null : `${course.next} · `}
                    <bdi>{percent(course.progress)}</bdi>
                </span>
            </span>
        </AppLink>
    );
}

/** Classic dashboard row: the same data, one line per course. */
export function CourseRow({ course }: { readonly course: CourseSummary }): ReactNode {
    const t = useT();
    const { percent } = useFormat();

    return (
        <AppLink className="k-course-row" href={course.href}>
            <bdi dir="ltr" className="k-course-row__code">
                {course.code}
            </bdi>
            <span className="k-course-row__main">
                <span className="k-course-row__title">{course.title}</span>
                <span className="k-course__meta">
                    {course.teacher}
                    {course.next === undefined ? null : ` · ${course.next}`}
                </span>
            </span>
            {course.nextStatus === undefined ? null : <StatusBadge status={course.nextStatus} />}
            <span className="k-course-row__progress">
                <ProgressBar label={t('ui.course_progress', { course: course.title })} value={course.progress} />
                <bdi>{percent(course.progress)}</bdi>
            </span>
        </AppLink>
    );
}

export interface Activity {
    readonly key: string;
    readonly href: string;
    readonly icon: IconName;
    readonly title: string;
    /** Type, size, exact deadline, points. */
    readonly meta: string;
    readonly status?: Status;
}

export interface CourseSection {
    readonly key: string;
    readonly title: string;
    /** "4 items" or "Opens 28 Dec". */
    readonly meta: string;
    readonly activities: readonly Activity[];
    readonly open: boolean;
    readonly current?: boolean;
}

interface CourseOutlineProps {
    readonly sections: readonly CourseSection[];
    /** Classic shows a list of sections; Modern shows the same data on a timeline. */
    readonly look: 'classic' | 'modern';
}

export function CourseOutline({ sections, look }: CourseOutlineProps): ReactNode {
    return (
        <div className={cx('k-outline', look === 'modern' && 'k-outline--timeline')}>
            {sections.map((section, index) => (
                <details key={section.key} className={cx('k-section', section.current === true && 'k-section--current')} open={section.open}>
                    <summary className="k-section__head">
                        <span className="k-section__num">{String(index + 1).padStart(2, '0')}</span>
                        <h2 className="k-section__title">{section.title}</h2>
                        <span className="k-section__meta">{section.meta}</span>
                        <Icon name="chevron-down" />
                    </summary>
                    {section.activities.map((activity) => (
                        <AppLink
                            key={activity.key}
                            className={cx('k-activity', activity.status === 'done' && 'k-activity--done')}
                            href={activity.href}
                        >
                            <Icon name={activity.icon} />
                            <span className="k-activity__body">
                                <span className="k-activity__title">{activity.title}</span>
                                <span className="k-activity__meta">{activity.meta}</span>
                            </span>
                            {activity.status === undefined ? null : <StatusBadge status={activity.status} />}
                        </AppLink>
                    ))}
                </details>
            ))}
        </div>
    );
}
