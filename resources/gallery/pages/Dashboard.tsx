import type { ReactNode } from 'react';

import { useFormat, useLocale } from '@/i18n';
import { useAppearance } from '@/shell';
import { Alert, AppLink, Card, Columns, CourseCard, CourseRow, Grid, PageHeader, Stack, UpcomingList } from '@/ui';

import { courses, today, upcoming } from '../samples';
import { useSample } from '../text';

export function Dashboard(): ReactNode {
    const s = useSample();
    const { locale } = useLocale();
    const format = useFormat();
    const { style } = useAppearance();
    const list = courses(locale, format);

    return (
        <Stack>
            <PageHeader title={s('greeting')} meta={`${format.longDate(today)} · ${s('term')}`} />
            <Alert title={s('movedTitle')}>{s('movedText')}</Alert>
            <Columns side={<UpcomingList title={s('dueSoon')} items={upcoming(locale)} action={<AppLink href="/course">{s('seeAll')}</AppLink>} />}>
                {style === 'classic' ? (
                    <Card title={s('courses')} flush>
                        {list.map((course) => (
                            <CourseRow key={course.code} course={course} />
                        ))}
                    </Card>
                ) : (
                    <Grid>
                        {list.map((course) => (
                            <CourseCard key={course.code} course={course} />
                        ))}
                    </Grid>
                )}
            </Columns>
        </Stack>
    );
}
