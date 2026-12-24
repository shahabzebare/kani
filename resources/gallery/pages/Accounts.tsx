import type { ComponentProps, ReactNode } from 'react';

import { useLocale, type Locale } from '@/i18n';

import Activate from '../../../Modules/Users/resources/js/pages/Activate';
import Access from '../../../Modules/Users/resources/js/pages/Admin/Access';
import Account from '../../../Modules/Users/resources/js/pages/Admin/Account';
import AccountForm from '../../../Modules/Users/resources/js/pages/Admin/AccountForm';
import Accounts from '../../../Modules/Users/resources/js/pages/Admin/Accounts';
import Activation from '../../../Modules/Users/resources/js/pages/Admin/Activation';
import ActivationForm from '../../../Modules/Users/resources/js/pages/Admin/ActivationForm';
import Activations from '../../../Modules/Users/resources/js/pages/Admin/Activations';
import Roles from '../../../Modules/Users/resources/js/pages/Admin/Roles';
import Units from '../../../Modules/Users/resources/js/pages/Admin/Units';
import ChangePassword from '../../../Modules/Users/resources/js/pages/ChangePassword';
import Profile from '../../../Modules/Users/resources/js/pages/Profile';
import Settings from '../../../Modules/Users/resources/js/pages/Settings';
import SignIn from '../../../Modules/Users/resources/js/pages/SignIn';
import { sample } from '../text';

type AccountProps = ComponentProps<typeof Account>;
type UnitsProps = ComponentProps<typeof Units>;

const people = [
    { key: 'avin', number: '20261001', roles: [], status: 'suspended', source: 'sis', lastSeenAt: '2026-12-20T07:40:00+03:00' },
    { key: 'dilshad', number: null, roles: [], status: 'active', source: 'manual', lastSeenAt: '2026-12-14T11:05:00+03:00' },
    { key: 'hana', number: null, roles: ['org_viewer'], status: 'active', source: 'manual', lastSeenAt: '2026-12-19T16:20:00+03:00' },
    { key: 'karwan', number: null, roles: [], status: 'pending', source: 'manual', lastSeenAt: null },
    { key: 'rezan', number: null, roles: ['org_manager'], status: 'active', source: 'manual', lastSeenAt: '2026-12-20T08:15:00+03:00' },
] as const;

const sampleUnits = [
    { id: 1, parentId: null, depth: 0, type: 'university', code: 'UNI', sample: 'university', people: 12 },
    { id: 2, parentId: 1, depth: 1, type: 'college', code: 'SCI', sample: 'science', people: 38 },
    { id: 3, parentId: 2, depth: 2, type: 'department', code: 'CS', sample: 'computing', people: 1240 },
    { id: 4, parentId: 2, depth: 2, type: 'department', code: 'MATH', sample: 'mathematics', people: 655 },
] as const;

const childTypes: UnitsProps['childTypes'] = {
    university: ['college', 'department', 'centre', 'office'],
    college: ['department', 'centre', 'office'],
    department: ['centre', 'office'],
    centre: ['centre', 'office'],
    office: ['centre', 'office'],
};

function units(locale: Locale): UnitsProps['units'] {
    return sampleUnits.map(({ sample: key, ...unit }) => ({
        ...unit,
        sisCode: null,
        label: sample(locale, key),
        name: { [locale]: sample(locale, key) },
        isVisible: true,
        isActive: true,
    }));
}

const unitChoices = (locale: Locale): AccountProps['assignableUnits'] => units(locale).map(({ id, label, depth }) => ({ id, name: label, depth }));

function rows(locale: Locale): ComponentProps<typeof Accounts>['accounts'] {
    return people.map(({ key, ...person }) => {
        const name = sample(locale, key);

        return { ...person, url: '/user', name, initials: name.slice(0, 1), username: person.number === null ? key : `s${person.number}`, email: `${key}@example.edu`, unit: sample(locale, 'computing') };
    });
}

function roles(locale: Locale): AccountProps['account']['roles'] {
    const given = { unit: sample(locale, 'science'), assignedBy: sample(locale, 'shilan'), isFromSis: false, removeUrl: '/roles', personUrl: '/user' };

    return [
        { ...given, id: 1, role: 'org_manager', personName: sample(locale, 'rezan') },
        { ...given, id: 2, role: 'org_viewer', personName: sample(locale, 'hana') },
    ];
}

export function SignInPage(): ReactNode {
    return <SignIn signInUrl="/dashboard" forgottenPasswordUrl="/sign-in" activateUrl="/activate" />;
}

export function OwnPassword(): ReactNode {
    return <ChangePassword saveUrl="/settings" cancelUrl="/settings" minLength={8} />;
}

export function OwnProfile(): ReactNode {
    const { locale } = useLocale();

    return (
        <Profile
            name={sample(locale, 'avin')}
            username="s20261001"
            studentNumber="20261001"
            staffNumber={null}
            unit={sample(locale, 'computing')}
            email="avin@example.edu"
            isEmailConfirmed
            phone="+9647501234567"
            timezone={null}
            siteTimezone="Asia/Baghdad"
            saveUrl="/profile"
            emailUrl="/profile"
        />
    );
}

export function OwnSettings(): ReactNode {
    return (
        <Settings
            passwordUrl="/change-password"
            profileUrl="/profile"
            sessionsUrl="/settings"
            sessions={[
                { hash: 'a', browser: 'Chrome', system: 'Android', ip: '192.0.2.10', lastActivityAt: '2026-12-20T08:55:00+03:00', isCurrent: true },
                { hash: 'b', browser: 'Firefox', system: 'Windows', ip: '198.51.100.7', lastActivityAt: '2026-12-19T14:10:00+03:00', isCurrent: false },
            ]}
        />
    );
}

export function AdminAccounts(): ReactNode {
    const { locale } = useLocale();

    return <Accounts accounts={rows(locale)} total={1945} perPage={50} list={{ search: null, filter: 'all', unit: null, page: 1 }} units={unitChoices(locale)} createUrl="/new-user" activationsUrl="/activations" />;
}

export function ActivateAccount(): ReactNode {
    return <Activate saveUrl="/dashboard" signInUrl="/sign-in" minLength={8} />;
}

function activationRuns(locale: Locale): ComponentProps<typeof Activations>['runs'] {
    const run = { audience: 'students', days: 14, createdBy: sample(locale, 'shilan') } as const;

    return [
        { ...run, url: '/activation', name: sample(locale, 'science'), people: 1895, activated: 1312, createdAt: '2026-12-20T09:10:00+03:00' },
        { ...run, url: '/activation', name: null, audience: 'staff', people: 240, activated: 240, createdAt: '2026-12-13T11:30:00+03:00' },
    ];
}

export function ActivationList(): ReactNode {
    const { locale } = useLocale();

    return <Activations runs={activationRuns(locale)} total={2} perPage={20} page={1} createUrl="/activation-form" />;
}

export function NewActivation(): ReactNode {
    const { locale } = useLocale();

    return (
        <ActivationForm
            form={{ unit: 2, group: null, groupId: null, audience: 'students', sendsLinks: true, replacesCodes: false, days: 14 }}
            groupName={null}
            waiting={1895}
            included={1883}
            withEmail={420}
            units={unitChoices(locale)}
            days={[7, 14, 30]}
            formUrl="/activation-form"
            saveUrl="/activation"
            cancelUrl="/activations"
        />
    );
}

export function OneActivation(): ReactNode {
    const { locale } = useLocale();
    const [run] = activationRuns(locale);
    const computing = sample(locale, 'computing');

    return run === undefined ? null : (
        <Activation
            run={run}
            sheets={[
                { number: 1, unit: computing, people: 500, activated: 431, prints: 1, printedAt: '2026-12-20T09:20:00+03:00', printUrl: '/admin/activations/sheets/1/print' },
                { number: 2, unit: computing, people: 320, activated: 211, prints: 2, printedAt: '2026-12-21T10:05:00+03:00', printUrl: '/admin/activations/sheets/2/print' },
                { number: 3, unit: sample(locale, 'mathematics'), people: 655, activated: 0, prints: 0, printedAt: null, printUrl: '/admin/activations/sheets/3/print' },
            ]}
            links={{ waiting: 0, sent: 412, failed: 8, skipped: 0 }}
            retryUrl="/activation"
            indexUrl="/activations"
            activateUrl="https://kani.example.edu/activate"
        />
    );
}

export function AdminAccountForm(): ReactNode {
    const { locale } = useLocale();

    return <AccountForm account={null} isFromSis={false} units={unitChoices(locale)} saveUrl="/users" cancelUrl="/users" />;
}

export function AdminAccount(): ReactNode {
    const { locale } = useLocale();
    const [suspended] = rows(locale);

    return suspended === undefined ? null : (
        <Account
            account={{
                ...suspended,
                studentNumber: suspended.number,
                staffNumber: null,
                phone: '+9647501234567',
                isEmailConfirmed: false,
                statusReason: sample(locale, 'reason'),
                statusChangedAt: '2026-12-15T09:30:00+03:00',
                lockedUntil: null,
                temporaryPasswordExpiresAt: null,
                createdAt: '2026-09-28T10:00:00+03:00',
                roles: roles(locale).slice(1),
            }}
            actions={['edit', 'reset_password', 'restore', 'archive', 'take_over']}
            assignableRoles={['registrar', 'org_manager', 'org_viewer']}
            assignableUnits={unitChoices(locale)}
            accessUrl="/access"
            indexUrl="/users"
            signInUrl="https://kani.example.edu/login"
        />
    );
}

export function AdminAccess(): ReactNode {
    const { locale } = useLocale();

    return (
        <Access
            name={sample(locale, 'rezan')}
            status="active"
            accountUrl="/user"
            question={{ ability: 'users.manage', unit: 3 }}
            isAllowed
            isParticipation={false}
            reasons={[
                { role: 'org_manager', unit: sample(locale, 'science'), hasAbility: true, coversUnit: true },
                { role: 'org_viewer', unit: sample(locale, 'university'), hasAbility: false, coversUnit: true },
            ]}
            abilities={['users.view', 'users.manage', 'reports.view']}
            units={unitChoices(locale)}
        />
    );
}

export function AdminRoles(): ReactNode {
    const { locale } = useLocale();

    return (
        <Roles
            holders={roles(locale)}
            total={2}
            perPage={50}
            page={1}
            roles={['site_admin', 'registrar', 'org_manager', 'org_viewer']}
            abilities={[
                { ability: 'users.view', roles: ['site_admin', 'registrar', 'org_manager', 'org_viewer'] },
                { ability: 'users.manage', roles: ['site_admin', 'registrar', 'org_manager'] },
                { ability: 'site.settings.manage', roles: ['site_admin'] },
            ]}
        />
    );
}

export function AdminUnits(): ReactNode {
    const { locale } = useLocale();

    return <Units units={units(locale)} childTypes={childTypes} unitsUrl="/units" />;
}
