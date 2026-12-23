import type { ReactNode } from 'react';

import { CourseFrame, EmptyState, type CourseHeader } from '@/ui';

import { ReportView } from '../components/ReportView';
import type { Report } from '../components/types';
import { useGradesT } from '../components/words';

/** The student's own grades in one course. No report while the course has no gradebook. */
export default function MyCourse({ course, report }: { readonly course: CourseHeader; readonly report: Report | null }): ReactNode {
    const t = useGradesT();

    return (
        <CourseFrame course={course} tab="grades">
            {report === null ? <EmptyState title={t('grades.none')}>{t('grades.none_text')}</EmptyState> : <ReportView report={report} />}
        </CourseFrame>
    );
}
