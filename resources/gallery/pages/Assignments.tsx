import type { ComponentProps, ReactNode } from 'react';

import { useLocale, type Locale } from '@/i18n';
import type { CourseHeader, UploadedFile } from '@/ui';

import type { Assignment, AssignmentValues, Grade, LateRules as Rules, QueueRow, Submission } from '../../../Modules/Assignments/resources/js/components/types';
import Extensions from '../../../Modules/Assignments/resources/js/pages/Extensions';
import Form from '../../../Modules/Assignments/resources/js/pages/Form';
import Grader from '../../../Modules/Assignments/resources/js/pages/Grader';
import Index from '../../../Modules/Assignments/resources/js/pages/Index';
import LateRules from '../../../Modules/Assignments/resources/js/pages/LateRules';
import LateRulesIndex from '../../../Modules/Assignments/resources/js/pages/LateRulesIndex';
import Queue from '../../../Modules/Assignments/resources/js/pages/Queue';
import Show from '../../../Modules/Assignments/resources/js/pages/Show';
import { groupPicker, sample } from '../text';

type QueueProps = ComponentProps<typeof Queue>;
type GraderProps = ComponentProps<typeof Grader>;
type ShowProps = ComponentProps<typeof Show>;
type OwnProps = NonNullable<ShowProps['own']>;

const megabyte = 1_048_576;
const day = 1440;

function header(locale: Locale): CourseHeader {
    return {
        id: 1,
        code: 'CS 301',
        title: sample(locale, 'databases'),
        url: '/course',
        isVisible: true,
        isArchived: false,
        tabs: [
            { key: 'course', label: sample(locale, 'content'), url: '/course' },
            { key: 'members', label: sample(locale, 'participants'), url: '/members' },
            { key: 'assignments', label: sample(locale, 'homework'), url: '/assignments' },
        ],
    };
}

const lateRules = (locale: Locale): Rules => ({
    scope: 'unit',
    unit: sample(locale, 'science'),
    steps: [
        { upToMinutes: day, percent: 5 },
        { upToMinutes: 3 * day, percent: 15 },
        { upToMinutes: null, percent: 50 },
    ],
});

export function sampleAssignment(locale: Locale): Assignment {
    return {
        id: 7,
        title: sample(locale, 'assignment4'),
        isVisible: true,
        opensAt: null,
        dueAt: '2026-12-27T23:59:00+03:00',
        cutoffAt: '2027-01-03T23:59:00+03:00',
        isExtended: false,
        acceptsFiles: true,
        acceptsText: true,
        maxFiles: 3,
        maxFileBytes: 20 * megabyte,
        allowedExtensions: ['pdf', 'docx'],
        wordLimit: 500,
        requireSubmit: true,
        requireStatement: true,
        maxPoints: 20,
        gradesAreFinal: false,
        lateRules: lateRules(locale),
    };
}

const file: UploadedFile = { id: 'f1', name: 'library-schema.docx', sizeBytes: 1.4 * megabyte, mimeType: 'application/msword', canPreview: false, url: '/files/f1' };

function sampleSubmission(locale: Locale): Submission {
    return {
        status: 'submitted',
        version: 3,
        text: `<p>${sample(locale, 'postText')}</p>`,
        wordCount: 14,
        files: [file],
        submittedAt: '2026-12-29T01:59:00+03:00',
        lateBySeconds: 26 * 3600,
        receiptCode: '7KQ2-M4XD',
        savedAt: '2026-12-29T01:59:00+03:00',
    };
}

const sampleGrade = (locale: Locale): Grade => ({
    version: 1,
    points: 18,
    penaltyPercent: 15,
    penaltyPoints: 3,
    lateBySeconds: 26 * 3600,
    finalPoints: 15,
    feedback: `<p>${sample(locale, 'feedbackText')}</p>`,
    files: [{ ...file, id: 'f2', name: 'library-schema-notes.docx' }],
    gradedBy: sample(locale, 'rezan'),
    gradedAt: '2026-12-30T10:00:00+03:00',
    releasedAt: '2026-12-31T10:00:00+03:00',
});

function showProps(locale: Locale): Omit<ShowProps, 'own' | 'grading'> {
    return {
        course: header(locale),
        assignment: sampleAssignment(locale),
        showsInstructions: true,
        instructions: `<p>${sample(locale, 'assignmentText')}</p>`,
        files: [{ ...file, id: 'f3', name: 'library-rules.pdf', mimeType: 'application/pdf', canPreview: true }],
        editUrl: null,
    };
}

const own = (changes: Partial<OwnProps> = {}): OwnProps => ({
    submission: null,
    grade: null,
    refusal: null,
    statement: 'This is my own work, and I have cited every source I used.',
    action: '/assignments/7/submission',
    ...changes,
});

export function StudentAssignment(): ReactNode {
    const { locale } = useLocale();
    const draft: Submission = { ...sampleSubmission(locale), status: 'draft', submittedAt: null, lateBySeconds: 0, receiptCode: null, savedAt: '2026-12-22T21:02:00+03:00' };

    return <Show {...showProps(locale)} own={own({ submission: draft })} grading={null} />;
}

export function SubmittedWork(): ReactNode {
    const { locale } = useLocale();

    return <Show {...showProps(locale)} own={own({ submission: sampleSubmission(locale), refusal: 'You have submitted this work.' })} grading={null} />;
}

export function ReturnedWork(): ReactNode {
    const { locale } = useLocale();

    return (
        <Show
            {...showProps(locale)}
            own={own({ submission: sampleSubmission(locale), grade: sampleGrade(locale), refusal: 'You have submitted this work.' })}
            grading={null}
        />
    );
}

const counts = { all: 6, needsGrading: 3, late: 1, graded: 2, notReleased: 1, notSubmitted: 1 };

export function TeacherAssignment(): ReactNode {
    const { locale } = useLocale();

    return <Show {...showProps(locale)} editUrl="/assignment-form" own={null} grading={{ counts, url: '/submissions' }} />;
}

export function AssignmentList(): ReactNode {
    const { locale } = useLocale();

    return (
        <Index
            course={header(locale)}
            lateRulesUrl="/late-rules-assignment"
            pages={{ page: 1, perPage: 50, total: 2 }}
            assignments={[
                { id: 6, title: sample(locale, 'assignment3'), isVisible: true, dueAt: '2026-12-13T23:59:00+03:00', submitted: 44, needsGrading: 0, url: '/submissions' },
                { id: 7, title: sample(locale, 'assignment4'), isVisible: false, dueAt: '2026-12-27T23:59:00+03:00', submitted: 5, needsGrading: 3, url: '/submissions' },
            ]}
        />
    );
}

const work: readonly (Pick<QueueRow, 'studentId' | 'status'> & Partial<QueueRow> & { readonly key: 'avin' | 'zana' | 'lana' | 'dilshad' | 'hana' })[] = [
    { studentId: 1, key: 'avin', status: 'graded', points: 18, finalPoints: 18, gradeVersion: 1, isReleased: true, submittedAt: '2026-12-26T18:40:00+03:00', fileCount: 1 },
    { studentId: 2, key: 'zana', status: 'graded', points: 16, finalPoints: 15, gradeVersion: 2, submittedAt: '2026-12-28T09:10:00+03:00', lateBySeconds: 33_060, fileCount: 2 },
    { studentId: 3, key: 'lana', status: 'needs_grading', submittedAt: '2026-12-29T01:59:00+03:00', lateBySeconds: 93_600, fileCount: 1 },
    { studentId: 4, key: 'dilshad', status: 'needs_grading', isResubmitted: true, extendedUntil: '2026-12-30T23:59:00+03:00', submittedAt: '2026-12-28T20:15:00+03:00', fileCount: 1 },
    { studentId: 5, key: 'hana', status: 'not_submitted', isLocked: true },
];

export function queueProps(locale: Locale): QueueProps {
    return {
        course: header(locale),
        assignment: sampleAssignment(locale),
        counts,
        pages: { page: 1, perPage: 50, total: 5 },
        filter: { filter: 'all', sort: 'name', search: null, group: null },
        groups: groupPicker(locale),
        canGrade: true,
        canRelease: true,
        editUrl: '/assignment-form',
        rows: work.map(({ key, ...row }) => {
            const name = sample(locale, key);

            return {
                name,
                initials: name.slice(0, 1),
                studentNumber: `2026100${row.studentId}`,
                submittedAt: null,
                lateBySeconds: 0,
                extendedUntil: null,
                isResubmitted: false,
                fileCount: 0,
                points: null,
                finalPoints: null,
                gradeVersion: 0,
                isReleased: false,
                isLocked: false,
                url: '/grader',
                ...row,
            };
        }),
    };
}

export function extensionsProps(locale: Locale): ComponentProps<typeof Extensions> {
    const by = { savedBy: sample(locale, 'rezan'), savedAt: '2026-12-22T10:15:00+03:00' };

    return {
        course: header(locale),
        assignment: sampleAssignment(locale),
        dueAtLocal: '2026-12-27T23:59',
        groups: [
            { id: 1, name: sample(locale, 'group') },
            { id: 2, name: sample(locale, 'lab2') },
        ],
        chosen: [],
        pages: { page: 1, perPage: 50, total: 2 },
        extensions: [
            { id: 2, studentId: null, groupId: 2, name: sample(locale, 'lab2'), initials: null, studentNumber: null, dueAt: '2026-12-29T23:59:00+03:00', dueAtLocal: '2026-12-29T23:59', reason: sample(locale, 'powerCut'), ...by },
            { id: 1, studentId: 4, groupId: null, name: sample(locale, 'dilshad'), initials: sample(locale, 'dilshad').slice(0, 1), studentNumber: '20261004', dueAt: '2026-12-30T23:59:00+03:00', dueAtLocal: '2026-12-30T23:59', reason: sample(locale, 'medicalReport'), ...by },
        ],
    };
}

export function AssignmentExtensions(): ReactNode {
    return <Extensions {...extensionsProps(useLocale().locale)} />;
}

export function GradingQueue(): ReactNode {
    return <Queue {...queueProps(useLocale().locale)} />;
}

export function graderProps(locale: Locale): GraderProps {
    const name = sample(locale, 'lana');

    return {
        course: header(locale),
        assignment: sampleAssignment(locale),
        student: { id: 3, name, initials: name.slice(0, 1), studentNumber: '20261003' },
        status: 'needs_grading',
        submission: sampleSubmission(locale),
        grade: null,
        penalty: { lateBySeconds: 26 * 3600, percent: 15, points: 3 },
        isLocked: false,
        overridePoints: null,
        canGrade: true,
        releasesAtOnce: false,
        notifies: true,
        maxFileBytes: 100 * megabyte,
        position: 3,
        total: 5,
        previousUrl: '/grader',
        nextUrl: '/grader',
        queueUrl: '/submissions',
        action: '/assignments/7/submissions/3',
    };
}

export function GradeStudent(): ReactNode {
    return <Grader {...graderProps(useLocale().locale)} />;
}

const values: Omit<AssignmentValues, 'title' | 'instructions'> = {
    fileIds: [],
    isVisible: true,
    alwaysShowInstructions: true,
    opensAt: null,
    dueAt: '2026-12-27T23:59',
    cutoffAt: '2027-01-03T23:59',
    acceptsFiles: true,
    acceptsText: true,
    maxFiles: 3,
    maxFileMegabytes: 20,
    allowedExtensions: ['pdf', 'docx'],
    wordLimit: 500,
    requireSubmit: true,
    requireStatement: true,
    maxPoints: 20,
    passPoints: null,
    categoryId: null,
    gradeReleaseMode: 'manual',
    notifyStudents: true,
    notifyGraders: 'none',
    latePenalties: true,
    recalculate: null,
};

export function EditAssignment(): ReactNode {
    const { locale } = useLocale();

    return (
        <Form
            course={header(locale)}
            action="/assignments/7"
            isNew={false}
            values={{ ...values, title: sample(locale, 'assignment4'), instructions: `<p>${sample(locale, 'assignmentText')}</p>` }}
            files={[]}
            hasWork
            hasGrades
            lateRulesUrl="/late-rules-assignment"
            categories={[{ id: 1, name: sample(locale, 'homework'), depth: 0 }]}
            maxUploadMegabytes={100}
            timeZone="Asia/Baghdad"
            lateRules={lateRules(locale)}
        />
    );
}

export function LateRulesOfAssignment(): ReactNode {
    const { locale } = useLocale();

    return (
        <LateRules
            course={header(locale)}
            scope="assignment"
            name={sample(locale, 'assignment4')}
            own={{
                scope: 'assignment',
                unit: null,
                steps: [
                    { upToMinutes: 120, percent: 0 },
                    { upToMinutes: null, percent: 10 },
                ],
            }}
            inherited={lateRules(locale)}
            action="/late-rules/assignment/7"
            backUrl="/assignment-form"
        />
    );
}

export function LateRulesOfUniversity(): ReactNode {
    const { locale } = useLocale();

    return (
        <LateRulesIndex
            places={[
                { unit: null, depth: 0, hasRules: false, url: '/late-rules-assignment' },
                { unit: sample(locale, 'science'), depth: 1, hasRules: true, url: '/late-rules' },
                { unit: sample(locale, 'computing'), depth: 2, hasRules: false, url: '/late-rules/3' },
            ]}
        />
    );
}
