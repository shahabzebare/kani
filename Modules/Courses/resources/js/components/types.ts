import type { CourseHeader } from '@/ui';

/* What the server sends. Each type matches the Data class named beside it. */

export type Role = 'teacher' | 'assistant' | 'student' | 'viewer';

/** ActivityFactsData */
export interface ActivityFacts {
    readonly fileType: string | null;
    readonly sizeBytes: number | null;
    readonly host: string | null;
    readonly target: 'new_tab' | 'same_tab' | null;
    readonly opensAt: string | null;
    readonly dueAt: string | null;
    readonly closesAt: string | null;
    readonly points: number | null;
}

/** OutlineItemData */
export interface OutlineItem {
    readonly id: number;
    readonly type: string;
    readonly title: string;
    readonly description: string | null;
    readonly isVisible: boolean;
    readonly url: string;
    readonly editUrl: string;
    readonly facts: ActivityFacts;
}

/** OutlineSectionData */
export interface OutlineSection {
    readonly id: number;
    readonly number: number;
    readonly title: string | null;
    readonly summary: string | null;
    readonly isVisible: boolean;
    readonly items: readonly OutlineItem[];
}

export interface ItemType {
    readonly key: string;
    readonly label: string;
    readonly icon: string;
    readonly group: 'resource' | 'activity';
    readonly description: string;
}

/** CourseNoticeData */
export interface CourseNotice {
    readonly title: string;
    readonly text: string;
    readonly url: string;
    readonly isNew: boolean;
    readonly isUrgent: boolean;
}

/** The page Courses::Course. */
export interface CoursePageProps {
    readonly course: CourseHeader;
    readonly altTitle: string | null;
    readonly summary: string | null;
    readonly sections: readonly OutlineSection[];
    /** What other modules put at the top, such as new announcements. */
    readonly notices: readonly CourseNotice[];
    readonly highlightedSectionId: number | null;
    /** The first day, only when sections are named by week. */
    readonly startsOn: string | null;
    readonly today: string;
    readonly people: { readonly teachers: readonly string[]; readonly students: number };
    readonly types: readonly ItemType[];
    readonly mode: 'view' | 'edit' | 'student';
    readonly canEdit: boolean;
    readonly seesHidden: boolean;
}

/** CourseCardData */
export interface CourseCardInfo {
    readonly id: number;
    readonly code: string;
    readonly title: string;
    readonly url: string;
    readonly teachers: readonly string[];
    readonly term: string | null;
    readonly orgUnit: string;
    readonly isVisible: boolean;
    readonly isArchived: boolean;
    readonly role: Role | null;
}

/** PageLinksData */
export interface Pages {
    readonly page: number;
    readonly perPage: number;
    readonly total: number;
}

/** OrgUnitSummaryData */
export interface OrgUnit {
    readonly id: number;
    readonly code: string;
    readonly name: string;
    readonly depth: number;
}

/** TermData */
export interface Term {
    readonly id: number;
    readonly name: string;
    readonly names: Readonly<Record<string, string>>;
    readonly startsOn: string;
    readonly endsOn: string;
    readonly courseCount: number;
}

/** ContentItemData */
export interface ContentItem {
    readonly id: number;
    readonly title: string;
    readonly description: string | null;
    readonly showDescription: boolean;
    readonly isVisible: boolean;
    readonly updatedAt: string;
}

/** What every form page of a content type gets. */
export interface ItemFormProps {
    readonly course: CourseHeader;
    /** Null for a new item. */
    readonly item: ContentItem | null;
    readonly action: string;
}

/** What every page that shows a content item gets. */
export interface ItemPageProps {
    readonly course: CourseHeader;
    readonly item: ContentItem;
    readonly editUrl: string | null;
}
