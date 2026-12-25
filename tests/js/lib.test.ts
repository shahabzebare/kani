import { readFileSync } from 'node:fs';

import { describe, expect, it } from 'vitest';

import { nextIndex, toVerticalKey } from '@/lib/keyboard';
import { pageAddress } from '@/lib/resolvePage';
import { foldText, matchesSearch } from '@/lib/search';
import { currentKey, phoneTabs } from '@/shell/navigation';
import type { NavItem } from '@/shell/types';
import { pageNumbers } from '@/ui/Pagination';

import spellings from '../search-text.json';

const item = (key: string, href: string): NavItem => ({ key, href, label: key, icon: 'file', badge: null });

describe('search', () => {
    it.each([
        ['كاروان', 'کاروان'],
        ['ڕێزان', 'ریزان'],
        ['CS-301', '301 cs'],
        ['Şîlan', 'silan'],
        ['CS ٣٠١', 'cs 301'],
        ['Database Systems', 'sys data'],
    ])('finds %s when typing %s', (text, query) => {
        expect(matchesSearch(text, query)).toBe(true);
    });

    it.each(spellings)('makes $stored equal to $typed, as the server does', ({ typed, stored, folded }) => {
        expect(foldText(typed)).toBe(folded);
        expect(foldText(stored)).toBe(folded);
    });

    it('does not match other words', () => {
        expect(matchesSearch('Networks', 'algebra')).toBe(false);
    });
});

describe('keyboard', () => {
    it('wraps at both ends', () => {
        expect(nextIndex('ArrowDown', 2, 3)).toBe(0);
        expect(nextIndex('ArrowUp', 0, 3)).toBe(2);
        expect(nextIndex('a', 0, 3)).toBeNull();
        expect(nextIndex('End', 0, 0)).toBeNull();
    });

    it('follows the reading direction', () => {
        expect(toVerticalKey('ArrowRight', 'ltr')).toBe('ArrowDown');
        expect(toVerticalKey('ArrowRight', 'rtl')).toBe('ArrowUp');
    });
});

describe('navigation', () => {
    const primary = [item('home', '/'), item('courses', '/courses'), item('grades', '/courses/grades')];

    it('marks the closest place as current', () => {
        const navigation = { primary, sections: [] };

        expect(currentKey(navigation, '/courses/12?tab=people')).toBe('courses');
        expect(currentKey(navigation, '/courses/grades/3')).toBe('grades');
        expect(currentKey(navigation, '/')).toBe('home');
        expect(currentKey(navigation, '/coursework')).toBeNull();
    });

    it('offers "More" on phones only when something is left out', () => {
        expect(phoneTabs(primary, []).more).toBe(false);
        expect(phoneTabs([...primary, ...primary], []).tabs).toHaveLength(4);
        expect(phoneTabs([...primary, ...primary], []).more).toBe(true);
    });
});

describe('pageNumbers', () => {
    it.each([
        [1, 1, [1]],
        [3, 10, [1, 2, 3, 4, 'gap-after', 10]],
        [5, 10, [1, 'gap-before', 4, 5, 6, 'gap-after', 10]],
        [10, 10, [1, 'gap-before', 9, 10]],
    ] as const)('page %d of %d', (page, last, expected) => {
        expect(pageNumbers(page, last)).toEqual(expected);
    });
});

describe('pageAddress', () => {
    it('finds pages of the app and of modules', () => {
        expect(pageAddress('Welcome')).toEqual({ module: null, path: '../pages/Welcome.tsx' });
        expect(pageAddress('Courses::Show/Index').path).toBe('../../../Modules/Courses/resources/js/pages/Show/Index.tsx');
    });
});

describe('tokens', () => {
    it('gives "follow the device" the same colours as Night ink', () => {
        const css = readFileSync('resources/css/tokens.css', 'utf8');
        const colours = (selector: string): readonly string[] =>
            (css.split(`${selector} {`)[1]?.split('}')[0] ?? '').split('\n').map((line) => line.trim()).filter((line) => line !== '');

        expect(colours('[data-theme="dark"]').length).toBeGreaterThan(20);
        expect(colours('[data-theme="system"]')).toEqual(colours('[data-theme="dark"]'));
    });
});
