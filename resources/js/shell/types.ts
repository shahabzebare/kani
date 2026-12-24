import type { Locale } from '@/i18n';

export type ShellStyle = 'classic' | 'modern';
export type Theme = 'light' | 'dark' | 'system';

export interface NavItem {
    readonly key: string;
    /** Already translated and filtered by permission on the server. */
    readonly label: string;
    readonly href: string;
    /** An icon name from ui/Icon. Unknown names show a file icon. */
    readonly icon: string;
    readonly badge: number | null;
}

export interface NavSection {
    readonly key: string;
    readonly label: string;
    readonly items: readonly NavItem[];
}

export interface ShellUser {
    readonly name: string;
    /** For a greeting. */
    readonly givenName: string;
    readonly initials: string;
    readonly profileUrl: string | null;
    readonly settingsUrl: string | null;
    readonly logoutUrl: string | null;
}

/** What the server shares with every page. HandleInertiaRequests must match it. */
export interface SharedProps {
    readonly locale: Locale;
    readonly timeZone: string;
    /** Set when a person's own zone differs from the university's. */
    readonly timeZoneLabel: string | null;
    readonly appearance: {
        readonly style: ShellStyle;
        readonly theme: Theme;
        /** Receives PUT with any of locale, theme and style. Null when choices can't be saved. */
        readonly updateUrl: string | null;
    };
    readonly university: { readonly name: string; readonly logoUrl: string | null };
    readonly user: ShellUser | null;
    readonly navigation: { readonly primary: readonly NavItem[]; readonly sections: readonly NavSection[] };
    readonly unreadNotifications: number;
    readonly notificationsUrl: string | null;
    /** Answers with the number of unread notifications, so that no page has to wait for it. */
    readonly unreadUrl: string | null;
}
