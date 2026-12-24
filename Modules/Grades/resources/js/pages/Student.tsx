import { router } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

import { ButtonLink, Code, CourseFrame, type CourseHeader } from '@/ui';

import { MarkDialog } from '../components/MarkDialog';
import { ReportView } from '../components/ReportView';
import type { Report, ReportItem } from '../components/types';
import { gradesUrl, listUrl } from '../components/urls';
import { useGradesT } from '../components/words';

interface StudentProps {
    readonly course: CourseHeader;
    readonly student: { readonly id: number; readonly name: string; readonly studentNumber: string | null };
    readonly report: Report;
    readonly canEdit: boolean;
}

/** All marks of one student, for the teacher. */
export default function Student({ course, student, report, canEdit }: StudentProps): ReactNode {
    const t = useGradesT();
    const [opened, setOpened] = useState<ReportItem | null>(null);

    return (
        <CourseFrame
            course={course}
            title={student.name}
            meta={student.studentNumber === null ? null : <Code>{student.studentNumber}</Code>}
            actions={
                <ButtonLink icon="clock" href={listUrl(gradesUrl(course.id, '/history'), { student: student.id })}>
                    {t('grades.history.title')}
                </ButtonLink>
            }
        >
            <ReportView report={report} onOpen={setOpened} />
            {opened === null ? null : (
                <MarkDialog
                    courseId={course.id}
                    student={student}
                    column={opened}
                    canEdit={canEdit}
                    onClose={() => {
                        setOpened(null);
                    }}
                    onChanged={() => {
                        router.reload({ only: ['report'] });
                    }}
                />
            )}
        </CourseFrame>
    );
}
