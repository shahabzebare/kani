import { isIconName } from '@/ui';
import type { PaletteGroup, PaletteItem } from '@/ui/CommandPalette';

/** SearchItemData on the server. */
interface FoundItem {
    readonly key: string;
    readonly label: string;
    readonly icon: string;
    readonly href: string;
    readonly detail: string | null;
    readonly hint: string | null;
}

interface FoundGroup {
    readonly key: string;
    readonly label: string;
    readonly items: readonly FoundItem[];
}

function isGroup(value: unknown): value is FoundGroup {
    return typeof value === 'object' && value !== null && 'key' in value && 'label' in value && 'items' in value && Array.isArray(value.items);
}

function toItem({ key, label, icon, href, detail, hint }: FoundItem): PaletteItem {
    return { key, label, href, icon: isIconName(icon) ? icon : 'file', ...(detail === null || detail === '' ? {} : { detail }), ...(hint === null ? {} : { hint }) };
}

/** Courses and people that this person may open. Rejects when the server gives no answer. */
export async function findEverywhere(search: string, signal: AbortSignal): Promise<readonly PaletteGroup[]> {
    const response = await fetch(`/search?${new URLSearchParams({ search }).toString()}`, { signal, headers: { Accept: 'application/json' } });

    if (!response.ok) {
        throw new Error(`The search answered ${response.status}.`);
    }

    const groups: unknown = await response.json();

    return Array.isArray(groups) ? groups.filter(isGroup).map(({ key, label, items }) => ({ key: `found-${key}`, label, items: items.map(toItem) })) : [];
}
