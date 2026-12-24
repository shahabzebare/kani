import type { ComponentProps, ReactNode } from 'react';

import { useLocale } from '@/i18n';

import Connection from '../../../Modules/Sis/resources/js/pages/Connection';
import Overview from '../../../Modules/Sis/resources/js/pages/Overview';
import Problems from '../../../Modules/Sis/resources/js/pages/Problems';
import Run from '../../../Modules/Sis/resources/js/pages/Run';
import { sample } from '../text';

type Runs = ComponentProps<typeof Overview>['runs'];

const run: Runs[number] = {
    id: 42,
    status: 'held_for_approval',
    trigger: 'schedule',
    startedBy: null,
    queuedAt: '2026-12-20T02:00:00+03:00',
    finishedAt: '2026-12-20T02:04:00+03:00',
    failure: null,
    counts: { user: { created: 12, updated: 3 }, course: { created: 1 }, membership: { created: 57, reactivated: 1 } },
    changeCount: 74,
};

const runs: Runs = [
    run,
    { ...run, id: 41, status: 'failed', failure: 'unreachable', counts: {}, changeCount: 0, queuedAt: '2026-12-19T02:00:00+03:00' },
    { ...run, id: 40, status: 'succeeded', changeCount: 1204, queuedAt: '2026-12-18T02:00:00+03:00' },
    { ...run, id: 39, status: 'partial', changeCount: 8, queuedAt: '2026-12-17T02:00:00+03:00' },
];

const pages = { page: 1, perPage: 50, total: 74 };

export function SyncOverview(): ReactNode {
    const { locale } = useLocale();

    return (
        <Overview
            connection={{ system: 'Sample student system', isPaused: false, lastSuccessAt: '2026-12-18T02:05:00+03:00', failures: 0, termCount: 1 }}
            nightlyAt="02:00"
            isActive={false}
            heldRunId={42}
            problemCount={6}
            runs={[...runs, { ...run, id: 38, status: 'succeeded_without_removals', trigger: 'manual', startedBy: sample(locale, 'shilan'), queuedAt: '2026-12-16T11:20:00+03:00' }]}
            pages={{ ...pages, total: 5 }}
            canConfigure
        />
    );
}

export function SyncRun(): ReactNode {
    const { locale } = useLocale();

    return (
        <Run
            run={run}
            holdReason="many_members"
            held={{
                groups: [
                    { courseId: 1, course: sample(locale, 'databases'), people: 41 },
                    { courseId: 2, course: sample(locale, 'networks'), people: 38 },
                    { courseId: null, course: null, people: 4 },
                ],
                total: 83,
            }}
            changes={[
                { id: 1, entity: 'user', action: 'updated', externalId: 'S-20261001', name: sample(locale, 'avin'), course: null, values: [{ field: 'home_org_unit_id', before: sample(locale, 'mathematics'), after: sample(locale, 'computing') }] },
                { id: 2, entity: 'membership', action: 'created', externalId: 'E-5512', name: sample(locale, 'zana'), course: sample(locale, 'databases'), values: [{ field: 'role', before: '', after: 'student' }] },
                { id: 3, entity: 'membership', action: 'reactivated', externalId: 'E-5513', name: sample(locale, 'lana'), course: sample(locale, 'networks'), values: [{ field: 'status', before: 'suspended', after: 'active' }] },
                { id: 4, entity: 'course', action: 'created', externalId: 'CS301-2026', name: null, course: null, values: [] },
            ]}
            pages={pages}
            filter={{ entity: null }}
        />
    );
}

export function SyncProblems(): ReactNode {
    const { locale } = useLocale();
    const problem = { entity: 'user', externalId: 'S-20261001', details: {}, name: sample(locale, 'avin'), url: '/user', firstSeenAt: '2026-12-18T02:00:00+03:00' } as const;

    return (
        <Problems
            problems={[
                { ...problem, id: 1, code: 'email_taken' },
                { ...problem, id: 2, code: 'manual_account_kept', name: sample(locale, 'zana'), details: { fields: 'given_name, father_name, home_org_unit_id' } },
                { ...problem, id: 3, code: 'record_invalid', name: sample(locale, 'lana'), url: null, details: { field: 'student_number' } },
                { ...problem, id: 4, code: 'course_missing', entity: 'course', externalId: 'CS405-2026', name: sample(locale, 'web'), url: '/course' },
                { ...problem, id: 5, code: 'role_unknown', entity: 'membership', externalId: 'E-7781', name: sample(locale, 'hana'), url: '/members', details: { role: 'auditor' } },
                { ...problem, id: 6, code: 'course_unknown', entity: 'membership', externalId: 'CS999', name: null, url: null },
            ]}
            pages={{ ...pages, total: 6 }}
            filter={{ code: null, ignored: false }}
            codes={['course_missing', 'course_unknown', 'email_taken', 'manual_account_kept', 'record_invalid', 'role_unknown']}
            canConfigure
        />
    );
}

export function SyncConnection(): ReactNode {
    const { locale } = useLocale();

    return (
        <Connection
            systems={[{ value: 'sample', label: 'Sample student system' }]}
            connection={{
                driver: 'sample',
                baseUrl: 'https://students.example.edu',
                keyEnd: '7f3c',
                terms: [
                    { code: '2026-1', name: { [locale]: sample(locale, 'term') }, startsOn: '2026-10-04', endsOn: '2027-01-21' },
                    { code: '2025-2', name: { [locale]: '2025-2' }, startsOn: '2026-02-08', endsOn: '2026-06-11' },
                ],
                termCodes: ['2026-1'],
                updatesTitles: true,
                closesMissing: false,
            }}
        />
    );
}

export function SyncStart(): ReactNode {
    return <Overview connection={null} nightlyAt="02:00" isActive={false} heldRunId={null} problemCount={0} runs={[]} pages={{ ...pages, total: 0 }} canConfigure />;
}
