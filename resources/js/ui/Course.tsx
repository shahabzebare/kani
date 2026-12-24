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
    /** 0 to 1. Left out where nothing is counted. */
    readonly progress?: number;
    /** Such as "Hidden". */
    readonly badge?: ReactNode;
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
                <span className="k-course__title">
                    <bdi>{course.title}</bdi>
                </span>
                <span className="k-course__meta">{course.teacher}</span>
                {course.nextStatus === undefined ? null : <StatusBadge status={course.nextStatus} />}
                {course.badge}
                {course.progress === undefined ? null : (
                    <ProgressBar label={t('ui.course_progress', { course: course.title })} value={course.progress} />
                )}
                {course.next === undefined && course.progress === undefined ? null : (
                    <span className="k-course__meta">
                        {course.next}
                        {course.next === undefined || course.progress === undefined ? null : ' · '}
                        {course.progress === undefined ? null : <bdi>{percent(course.progress)}</bdi>}
                    </span>
                )}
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
                <span className="k-course-row__title">
                    <bdi>{course.title}</bdi>
                </span>
                <span className="k-course__meta">
                    {course.teacher}
                    {course.next === undefined ? null : ` · ${course.next}`}
                </span>
            </span>
            {course.nextStatus === undefined ? null : <StatusBadge status={course.nextStatus} />}
            {course.badge}
            {course.progress === undefined ? null : (
                <span className="k-course-row__progress">
                    <ProgressBar label={t('ui.course_progress', { course: course.title })} value={course.progress} />
                    <bdi>{percent(course.progress)}</bdi>
                </span>
            )}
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
    /** Such as "Hidden". */
    readonly badge?: ReactNode;
    /** The teacher's description, shown under the title. */
    readonly note?: ReactNode;
    /** For an address that leaves the site. It opens as an ordinary link, never as an app page. */
    readonly external?: 'new_tab' | 'same_tab';
}

export interface CourseSection {
    readonly key: string;
    readonly title: string;
    /** "4 items" or "Opens 28 Dec". */
    readonly meta: string;
    /** Shown before the title: "03". Left out for a section without a number. */
    readonly number?: string;
    readonly badge?: ReactNode;
    /** The teacher's introduction. */
    readonly summary?: ReactNode;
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
            {sections.map((section) => (
                <details key={section.key} className={cx('k-section', section.current === true && 'k-section--current')} open={section.open}>
                    <summary className="k-section__head">
                        {section.number === undefined ? null : <span className="k-section__num">{section.number}</span>}
                        <h2 className="k-section__title">
                            <bdi>{section.title}</bdi>
                        </h2>
                        {section.badge}
                        <span className="k-section__meta">{section.meta}</span>
                        <Icon name="chevron-down" />
                    </summary>
                    {section.summary === undefined ? null : <div className="k-section__summary">{section.summary}</div>}
                    {section.activities.map((activity) => (
                        <ActivityRow key={activity.key} activity={activity} />
                    ))}
                </details>
            ))}
        </div>
    );
}

function ActivityRow({ activity }: { readonly activity: Activity }): ReactNode {
    const className = cx('k-activity', activity.status === 'done' && 'k-activity--done');
    const content = (
        <>
            <Icon name={activity.icon} />
            <ActivityText title={activity.title} meta={activity.meta} />
            {activity.badge}
            {activity.status === undefined ? null : <StatusBadge status={activity.status} />}
            {activity.external === undefined ? null : <Icon name="external" size="sm" />}
        </>
    );

    return (
        <div className="k-activity-wrap">
            {activity.external === undefined ? (
                <AppLink className={className} href={activity.href}>
                    {content}
                </AppLink>
            ) : (
                <a className={className} href={activity.href} {...(activity.external === 'new_tab' ? { target: '_blank', rel: 'noopener' } : {})}>
                    {content}
                </a>
            )}
            {activity.note === undefined ? null : <div className="k-activity__note">{activity.note}</div>}
        </div>
    );
}

export function ActivityText({ title, meta }: Pick<Activity, 'title' | 'meta'>): ReactNode {
    return (
        <span className="k-activity__body">
            <span className="k-activity__title">
                <bdi>{title}</bdi>
            </span>
            {meta === '' ? null : <span className="k-activity__meta">{meta}</span>}
        </span>
    );
}
