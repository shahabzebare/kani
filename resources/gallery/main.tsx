import { StrictMode, useEffect, useState, type ComponentType, type ReactNode } from 'react';
import { createRoot } from 'react-dom/client';

import { loadMessages, type Locale, type Messages } from '@/i18n';
import type { SharedProps } from '@/shell';
import { AppShell } from '@/shell/AppShell';
import { FocusShell } from '@/shell/FocusShell';
import ErrorPage from '@/pages/Error';
import { Providers } from '@/shell/Providers';

import { Controls } from './Controls';
import { onSaved, setPage, usePage } from './inertia';
import {
    ActivateAccount,
    ActivationList,
    AdminAccess,
    AdminAccount,
    AdminAccountForm,
    AdminAccounts,
    AdminRoles,
    AdminUnits,
    NewActivation,
    OneActivation,
    OwnPassword,
    OwnProfile,
    OwnSettings,
    SignInPage,
} from './pages/Accounts';
import {
    AssignmentExtensions,
    AssignmentList,
    EditAssignment,
    GradeStudent,
    GradingQueue,
    LateRulesOfAssignment,
    LateRulesOfUniversity,
    ReturnedWork,
    StudentAssignment,
    SubmittedWork,
    TeacherAssignment,
} from './pages/Assignments';
import { DiscussionBoard, DiscussionList, DiscussionTopic, EveryAnnouncement, NewDiscussion, NewTopic, NewsOfCourse, ReadAnnouncement, WriteAnnouncement } from './pages/Communication';
import { Components } from './pages/Components';
import {
    AddFiles,
    AddLink,
    AddVideo,
    Course,
    CourseBin,
    CourseEditing,
    CourseGroups,
    CourseMembers,
    EditCourseSettings,
    EveryCourse,
    GroupMembers,
    NewCourse,
    OpenFile,
    OwnCourses,
    ReadPage,
    TermList,
    WatchVideo,
    WritePage,
} from './pages/Courses';
import { AdminHome, Dashboard, EveryDeadline, TeacherHome } from './pages/Dashboard';
import { Inbox, NotificationLog, NotificationRules, NotificationSettings } from './pages/Notifications';
import { BankQuestion, EditQuestion, ImportCheck, ImportDone, ImportLetters, ImportQuestions, NewQuestion, QuestionBank } from './pages/Questions';
import { CorrectMarks, CorrectMarksPreview, ExamPage, MarkingQueue, NewQuiz, QuizExtensions, QuizForStaff, QuizLayout, QuizReceipt, QuizResults, QuizReview, QuizStart } from './pages/Quizzes';
import { GradebookSetup, GradeColumn, GradeHistory, Grades, OwnCourseGrades, OwnGrades, StudentGrades } from './pages/Grades';
import { InactiveInCourse, InactiveInUnit, MarksOfCourse, MarksOfUnit, MissingInCourse, MissingInUnit, ReportHasToWait } from './pages/Reports';
import { UploadCheck, UploadChooseColumns, UploadChooseLetters, UploadDone, UploadPeople } from './pages/UserUpload';
import { SyncConnection, SyncOverview, SyncProblems, SyncRun, SyncStart } from './pages/StudentSystem';
import { sharedProps } from './samples';
import { answerRequests } from './server';

import '../css/app.css';

const files = import.meta.glob<Messages>(['../../lang/*.json', '../../Modules/*/lang/*.json'], { import: 'default' });

const pages: Readonly<Record<string, ComponentType>> = {
    dashboard: Dashboard,
    'teacher-home': TeacherHome,
    'admin-home': AdminHome,
    deadlines: EveryDeadline,
    course: Course,
    quiz: ExamPage,
    'quiz-start': QuizStart,
    'quiz-receipt': QuizReceipt,
    'quiz-staff': QuizForStaff,
    'quiz-extensions': QuizExtensions,
    'quiz-form': NewQuiz,
    'quiz-questions': QuizLayout,
    'quiz-results': QuizResults,
    'quiz-review': QuizReview,
    'quiz-marking': MarkingQueue,
    'quiz-regrade': CorrectMarks,
    'quiz-regrade-preview': CorrectMarksPreview,
    questions: QuestionBank,
    question: BankQuestion,
    import: ImportQuestions,
    'import-preview': ImportCheck,
    'import-letters': ImportLetters,
    'import-done': ImportDone,
    'new-question': NewQuestion,
    'edit-question': EditQuestion,
    gradebook: Grades,
    'grade-column': GradeColumn,
    'gradebook-setup': GradebookSetup,
    'grade-history': GradeHistory,
    'student-grades': StudentGrades,
    grades: OwnGrades,
    'own-course-grades': OwnCourseGrades,
    components: Components,
    courses: OwnCourses,
    'edit-course': CourseEditing,
    'all-courses': EveryCourse,
    'new-course': NewCourse,
    'course-settings': EditCourseSettings,
    members: CourseMembers,
    groups: CourseGroups,
    group: GroupMembers,
    'recycle-bin': CourseBin,
    terms: TermList,
    page: ReadPage,
    'page-form': WritePage,
    file: OpenFile,
    'file-form': AddFiles,
    'link-form': AddLink,
    video: WatchVideo,
    'video-form': AddVideo,
    assignment: StudentAssignment,
    submitted: SubmittedWork,
    returned: ReturnedWork,
    assignments: AssignmentList,
    'assignment-teacher': TeacherAssignment,
    'assignment-form': EditAssignment,
    submissions: GradingQueue,
    extensions: AssignmentExtensions,
    grader: GradeStudent,
    'late-rules': LateRulesOfUniversity,
    'late-rules-assignment': LateRulesOfAssignment,
    announcements: EveryAnnouncement,
    'course-announcements': NewsOfCourse,
    announcement: ReadAnnouncement,
    'announcement-form': WriteAnnouncement,
    'course-discussions': DiscussionList,
    discussions: DiscussionBoard,
    'discussion-form': NewDiscussion,
    topics: DiscussionTopic,
    'new-topic': NewTopic,
    'user-uploads': UploadPeople,
    'user-upload': UploadCheck,
    'user-upload-letters': UploadChooseLetters,
    'user-upload-columns': UploadChooseColumns,
    'user-upload-done': UploadDone,
    notifications: Inbox,
    'notification-settings': NotificationSettings,
    'notification-rules': NotificationRules,
    'notification-log': NotificationLog,
    'sign-in': SignInPage,
    activate: ActivateAccount,
    users: AdminAccounts,
    activations: ActivationList,
    activation: OneActivation,
    'activation-form': NewActivation,
    'new-user': AdminAccountForm,
    user: AdminAccount,
    access: AdminAccess,
    roles: AdminRoles,
    units: AdminUnits,
    profile: OwnProfile,
    settings: OwnSettings,
    'change-password': OwnPassword,
    'student-system': SyncOverview,
    'student-system-start': SyncStart,
    sync: SyncRun,
    'sync-problems': SyncProblems,
    'sync-connection': SyncConnection,
    'course-missing': MissingInCourse,
    'course-spread': MarksOfCourse,
    'course-inactive': InactiveInCourse,
    'unit-missing': MissingInUnit,
    'unit-spread': MarksOfUnit,
    'unit-inactive': InactiveInUnit,
    'report-busy': ReportHasToWait,
    'not-found': () => <ErrorPage status={404} />,
    'no-access': () => <ErrorPage status={403} />,
};

const focusPages: ReadonlySet<string> = new Set(['quiz', 'quiz-receipt', 'sign-in', 'activate', 'change-password']);
/** Pages whose links are made in the browser keep their real addresses. */
const addresses: readonly (readonly [pattern: RegExp, name: string])[] = [
    [/^\/assignments\/\d+\/extensions/, 'extensions'],
    [/^\/quizzes\/\d+\/extensions/, 'quiz-extensions'],
    [/^\/discussions\/\d+\/topics\/create/, 'new-topic'],
    [/^\/courses\/\d+\/announcements/, 'course-announcements'],
    [/^\/courses\/\d+\/discussions/, 'course-discussions'],
    [/^\/courses\/\d+\/reports\/missing/, 'course-missing'],
    [/^\/courses\/\d+\/reports\/grades/, 'course-spread'],
    [/^\/courses\/\d+\/reports\/inactive/, 'course-inactive'],
    [/^\/admin\/reports\/missing/, 'unit-missing'],
    [/^\/admin\/reports\/grades/, 'unit-spread'],
    [/^\/admin\/reports\/inactive/, 'unit-inactive'],
    [/^\/courses\/\d+\/grades\/columns/, 'grade-column'],
    [/^\/courses\/\d+\/grades\/students/, 'student-grades'],
    [/^\/courses\/\d+\/grades\/setup/, 'gradebook-setup'],
    [/^\/courses\/\d+\/grades\/history/, 'grade-history'],
    [/^\/courses\/\d+\/grades/, 'gradebook'],
];

function pageName(url: string): string {
    return addresses.find(([pattern]) => pattern.test(url))?.[1] ?? url.split('/')[1] ?? '';
}


interface Choice {
    readonly locale: Locale;
    readonly style: SharedProps['appearance']['style'];
    readonly theme: SharedProps['appearance']['theme'];
}

function startTheme(): Choice['theme'] {
    const { theme } = document.documentElement.dataset;

    return theme === 'dark' || theme === 'light' ? theme : 'system';
}

let choice: Choice = { locale: 'kmr-Arab', style: 'modern', theme: startTheme() };

async function show(next: Choice): Promise<void> {
    const wanted = Object.entries(files).filter(([path]) => path.endsWith(`/${next.locale}.json`));
    await Promise.all(wanted.map(([path, loader]) => loadMessages(next.locale, path, loader)));

    choice = next;
    setPage({ props: sharedProps(next.locale, next), url: `/${location.hash.slice(1)}` });
}

function Gallery(): ReactNode {
    const { props, url } = usePage();
    const [name, setName] = useState('dashboard');
    const asked = pageName(url);

    // Anchors such as the skip link also change the hash. Only page names change the page.
    if (asked !== name && asked in pages) {
        setName(asked);
    }

    useEffect(() => {
        const onHash = (): void => {
            void show(choice);
        };

        addEventListener('hashchange', onHash);

        return () => {
            removeEventListener('hashchange', onHash);
        };
    }, []);

    const Page = pages[name] ?? Dashboard;
    const Shell = focusPages.has(name) ? FocusShell : AppShell;

    return (
        <Providers>
            <Controls />
            <Shell>
                <Page key={props.locale} />
            </Shell>
        </Providers>
    );
}

onSaved((saved) => {
    void show({ ...choice, ...saved });
});

answerRequests();

const root = document.querySelector('#app');

if (root !== null) {
    void show(choice).then(() => {
        createRoot(root).render(
            <StrictMode>
                <Gallery />
            </StrictMode>,
        );
    });
}
