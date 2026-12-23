export type AccountStatus = 'pending' | 'active' | 'suspended' | 'archived';
export type AccountSource = 'manual' | 'csv' | 'sis' | 'moodle_import';
export type StaffRole = 'site_admin' | 'registrar' | 'org_manager' | 'org_viewer';
export type AccountAction = 'edit' | 'reset_password' | 'unlock' | 'suspend' | 'restore' | 'archive' | 'anonymise' | 'delete' | 'take_over';

export interface AccountRow {
    readonly url: string;
    readonly name: string;
    readonly initials: string;
    readonly username: string;
    readonly number: string | null;
    readonly email: string | null;
    readonly unit: string | null;
    readonly roles: readonly StaffRole[];
    readonly status: AccountStatus;
    readonly source: AccountSource;
    readonly lastSeenAt: string | null;
}

export interface HeldRole {
    readonly id: number;
    readonly role: StaffRole;
    readonly unit: string | null;
    readonly assignedBy: string | null;
    readonly isFromSis: boolean;
    readonly removeUrl: string | null;
    readonly personName: string | null;
    readonly personUrl: string | null;
}

export interface Unit {
    readonly id: number;
    readonly name: string;
    readonly depth: number;
}
