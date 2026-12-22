import type { NavItem, NavSection, SharedProps } from './types';

/** The one item to mark as current: the longest address the page sits under. */
export function currentKey(navigation: SharedProps['navigation'], url: string): string | null {
    const path = new URL(url, 'https://kani.invalid').pathname;
    const items = [...navigation.primary, ...navigation.sections.flatMap((section) => section.items)];
    let best: { readonly key: string; readonly length: number } | null = null;

    for (const item of items) {
        const target = new URL(item.href, 'https://kani.invalid').pathname;
        const under = path === target || (target !== '/' && path.startsWith(`${target}/`));

        if (under && (best === null || target.length > best.length)) {
            best = { key: item.key, length: target.length };
        }
    }

    return best?.key ?? null;
}

const tabLimit = 4;

/** Bottom bar on phones: four places, plus a "More" button when there are others. */
export function phoneTabs(primary: readonly NavItem[], sections: readonly NavSection[]): { readonly tabs: readonly NavItem[]; readonly more: boolean } {
    const more = primary.length > tabLimit || sections.length > 0;

    return { tabs: primary.slice(0, tabLimit), more };
}
