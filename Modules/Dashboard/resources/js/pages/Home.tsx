import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { useAppearance } from '@/shell';
import {
    Alert,
    AppLink,
    Badge,
    ButtonLink,
    Card,
    Columns,
    CourseCard,
    CourseRow,
    EmptyState,
    Grid,
    isIconName,
    ListLink,
    PageHeader,
    Row,
    Stack,
    UpcomingList,
    type CourseSummary,
} from '@/ui';

import type { AgendaRow, AttentionInfo, HomeCourse, News, WaitingWork } from '../components/types';
import { useUpcoming } from '../components/useUpcoming';
import { useDashboardT } from '../components/words';

interface HomeProps {
    readonly now: string;
    readonly term: { readonly name: string; readonly week: number | null } | null;
    /** The first ones of the running terms, the most pressing first. */
    readonly courses: readonly HomeCourse[];
    /** With those of terms that are over. */
    readonly courseCount: number;
    readonly isStudent: boolean;
    readonly isTeacher: boolean;
    readonly toDo: readonly AgendaRow[];
    readonly expected: readonly AgendaRow[];
    readonly toGrade: readonly WaitingWork[];
    /** How many pieces of work wait, on the list or not. */
    readonly toGradeCount: number;
    readonly urgent: News | null;
    readonly announcements: readonly News[];
    readonly attention: readonly AttentionInfo[];
}

const bands = [1, 2, 3, 4, 5] as const;

/** Where people land after sign-in: what needs them now. Each part shows only to those it concerns. */
export default function Home(props: HomeProps): ReactNode {
    const { now, term, courses, courseCount, isStudent, isTeacher, toDo, expected, toGrade, toGradeCount, urgent, announcements, attention } = props;
    const t = useDashboardT();
    const { longDate, number } = useFormat();
    const upcoming = useUpcoming(now);
    const { navigation } = usePage().props;
    const sections = navigation.sections.filter((section) => section.items.length > 0);
    const all = (
        <AppLink href="/deadlines">{t('dashboard.see_all')}</AppLink>
    );

    const side = (
        <>
            {isStudent ? <DeadlineCard title={t('dashboard.due_soon')} rows={toDo.map(upcoming)} action={all} empty={t('dashboard.nothing_due')} /> : null}
            {isTeacher ? <DeadlineCard title={t('dashboard.expected')} rows={expected.map(upcoming)} action={all} empty={t('dashboard.nothing_expected')} /> : null}
            <NewsCard news={announcements} />
        </>
    );

    return (
        <Stack>
            <Head title={t('home.title')} />
            <PageHeader title={useGreeting(now)} meta={[longDate(now), termText(term, t)].filter((part) => part !== '').join(' · ')} />
            {urgent === null ? null : (
                <Alert tone="warning" icon="megaphone" title={urgent.title}>
                    <AppLink href={urgent.url}>{t('dashboard.read')}</AppLink>
                </Alert>
            )}
            {attention.map((item) => (
                <Alert key={item.key} tone={item.tone} title={item.title}>
                    {item.text} <AppLink href={item.url}>{item.action}</AppLink>
                </Alert>
            ))}
            <Columns side={side} sideFirst={isStudent}>
                {isTeacher ? (
                    <Card title={t('dashboard.to_grade')} action={toGradeCount === 0 ? undefined : <Badge>{number(toGradeCount)}</Badge>} flush={toGrade.length > 0}>
                        {toGrade.length === 0 ? t('dashboard.nothing_to_grade') : toGrade.map((work) => <WaitingLine key={work.key} work={work} />)}
                    </Card>
                ) : null}
                {courseCount === 0 && sections.length === 0 ? <EmptyState title={t('dashboard.no_courses')}>{t('dashboard.no_courses_text')}</EmptyState> : null}
                {courses.length === 0 ? null : <Courses courses={courses} />}
                {sections.map((section) => (
                    <Card key={section.key} title={section.label}>
                        <Row>
                            {section.items.map((item) => (
                                <ButtonLink key={item.key} href={item.href} icon={isIconName(item.icon) ? item.icon : 'file'}>
                                    {item.label}
                                </ButtonLink>
                            ))}
                        </Row>
                    </Card>
                ))}
            </Columns>
        </Stack>
    );
}

function useGreeting(now: string): string {
    const t = useDashboardT();
    const { time } = useFormat();
    const { user } = usePage().props;
    const hour = Number(time(now).slice(0, 2));
    const name = user?.givenName ?? '';

    if (hour >= 4 && hour < 12) {
        return t('dashboard.good_morning', { name });
    }

    return hour >= 12 && hour < 18 ? t('dashboard.good_afternoon', { name }) : t('dashboard.good_evening', { name });
}

function termText(term: HomeProps['term'], t: ReturnType<typeof useDashboardT>): string {
    if (term === null) {
        return '';
    }

    return term.week === null ? term.name : t('dashboard.term_week', { term: term.name, week: term.week });
}

interface DeadlineCardProps {
    readonly title: string;
    readonly rows: Parameters<typeof UpcomingList>[0]['items'];
    readonly action: ReactNode;
    readonly empty: string;
}

function DeadlineCard({ title, rows, action, empty }: DeadlineCardProps): ReactNode {
    return rows.length === 0 ? (
        <Card title={title} action={action}>
            {empty}
        </Card>
    ) : (
        <UpcomingList title={title} items={rows} action={action} />
    );
}

function WaitingLine({ work }: { readonly work: WaitingWork }): ReactNode {
    const t = useDashboardT();
    const { date } = useFormat();

    return (
        <ListLink href={work.url} title={work.title} meta={`${work.courseCode} · ${t('dashboard.waiting_since', { date: date(work.since) })}`}>
            <Badge>{t.plural('dashboard.waiting', work.count)}</Badge>
        </ListLink>
    );
}

function NewsCard({ news }: { readonly news: readonly News[] }): ReactNode {
    const t = useDashboardT();
    const { date } = useFormat();

    return (
        <Card title={t('dashboard.announcements')} action={<AppLink href="/announcements">{t('dashboard.all')}</AppLink>} flush={news.length > 0}>
            {news.length === 0
                ? t('dashboard.no_announcements')
                : news.map((item) => (
                      <ListLink
                          key={item.id}
                          href={item.url}
                          title={item.title}
                          meta={[item.place, item.publishedAt === null ? null : date(item.publishedAt)].filter((part) => part !== null).join(' · ')}
                      >
                          {item.isRead ? null : <Badge tone="accent">{t('dashboard.new')}</Badge>}
                      </ListLink>
                  ))}
        </Card>
    );
}

function Courses({ courses }: { readonly courses: readonly HomeCourse[] }): ReactNode {
    const t = useDashboardT();
    const { deadline } = useFormat();
    const { style } = useAppearance();

    const list = courses.map(({ id, url, code, title, teachers, isVisible, next }): CourseSummary & { readonly id: number } => ({
        id,
        href: url,
        code,
        title,
        teacher: teachers.join(' · '),
        band: bands[id % bands.length] ?? 1,
        ...(next === null ? {} : { next: next.status === 'overdue' ? next.title : `${next.title} · ${deadline(next.at)}` }),
        ...(next?.status === 'overdue' ? { nextStatus: 'overdue' } : {}),
        ...(isVisible ? {} : { badge: <Badge icon="lock">{t('ui.hidden')}</Badge> }),
    }));

    return (
        <Card title={t('dashboard.courses')} action={<AppLink href="/courses">{t('dashboard.all')}</AppLink>} flush={style === 'classic'}>
            {style === 'classic' ? (
                list.map((course) => <CourseRow key={course.id} course={course} />)
            ) : (
                <Grid>
                    {list.map((course) => (
                        <CourseCard key={course.id} course={course} />
                    ))}
                </Grid>
            )}
        </Card>
    );
}
