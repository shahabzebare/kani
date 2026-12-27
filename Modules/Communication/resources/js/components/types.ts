import type { UploadedFile } from '@/ui';

/* What the server sends. Each type matches the Data class named beside it. */

/** UserSummaryData, the part these pages use. */
export interface Person {
    readonly id: number;
    readonly name: string;
    readonly initials: string;
}

export type Audience = 'everyone' | 'students' | 'staff' | 'group';

export type AnnouncementStatus = 'draft' | 'scheduled' | 'published';

/** AnnouncementData */
export interface Announcement {
    readonly id: number;
    readonly title: string;
    readonly excerpt: string;
    readonly place: string | null;
    readonly author: Person | null;
    readonly audience: Audience;
    /** For the audience 'group'. Null when the group was deleted. */
    readonly group: string | null;
    readonly status: AnnouncementStatus;
    readonly isUrgent: boolean;
    readonly isPinned: boolean;
    readonly isRead: boolean;
    readonly publishedAt: string | null;
    readonly editedAt: string | null;
    readonly url: string;
}

/** BoardMode */
export type BoardMode = 'open' | 'staff_threads';

/** BoardRowData */
export interface BoardRow {
    readonly id: number;
    readonly title: string;
    readonly isVisible: boolean;
    readonly topics: number;
    readonly newPosts: number;
    readonly lastPostAt: string | null;
    readonly url: string;
}

/** ThreadRowData */
export interface TopicRow {
    readonly id: number;
    readonly title: string;
    readonly author: Person | null;
    readonly replies: number;
    readonly newPosts: number;
    readonly lastPostAt: string;
    readonly lastPostBy: Person | null;
    readonly isPinned: boolean;
    readonly isLocked: boolean;
    readonly url: string;
}

/** PostData */
export interface Post {
    readonly id: number;
    readonly author: Person | null;
    readonly isTeacher: boolean;
    /** Null when it was removed. */
    readonly body: string | null;
    readonly files: readonly UploadedFile[];
    readonly createdAt: string;
    readonly editedAt: string | null;
    readonly replyTo: { readonly id: number; readonly author: string; readonly excerpt: string | null } | null;
    readonly isNew: boolean;
    readonly canEdit: boolean;
    readonly canDelete: boolean;
}

/** ContentItemData, the part these pages use. */
export interface Board {
    readonly id: number;
    readonly title: string;
    readonly description: string | null;
    readonly showDescription: boolean;
    readonly isVisible: boolean;
}

/** PageLinksData */
export interface Pages {
    readonly page: number;
    readonly perPage: number;
    readonly total: number;
}
