import { describe, expect, it } from 'vitest';

import { withItem, withMovedItem, withMovedSection, withoutItem, withoutSection, withSection } from '../../resources/js/components/changes';
import { listUrl } from '../../resources/js/components/listUrl';
import { currentSectionId } from '../../resources/js/components/sections';
import type { OutlineItem, OutlineSection } from '../../resources/js/components/types';

const facts: OutlineItem['facts'] = { fileType: null, sizeBytes: null, host: null, target: null, opensAt: null, dueAt: null, closesAt: null, points: null };

function section(id: number, items: readonly number[] = []): OutlineSection {
    return {
        id,
        number: id,
        title: null,
        summary: null,
        isVisible: true,
        items: items.map((key) => ({ id: key, type: 'page', title: `Item ${key}`, description: null, isVisible: true, url: '/', editUrl: '/', facts })),
    };
}

const sections = [section(0), section(1, [10, 11, 12]), section(2, [20])];
const items = (all: readonly OutlineSection[]): readonly (readonly number[])[] => all.map((row) => row.items.map(({ id }) => id));
const order = (all: readonly OutlineSection[]): readonly (readonly number[])[] => all.map(({ id, number }) => [id, number]);

describe('changes shown before the server answers', () => {
    it('moves an item inside its section, counting the other rows only', () => {
        expect(items(withMovedItem(sections, 10, 1, 2))).toEqual([[], [11, 12, 10], [20]]);
        expect(items(withMovedItem(sections, 12, 1, 0))).toEqual([[], [12, 10, 11], [20]]);
    });

    it('moves an item to another section', () => {
        expect(items(withMovedItem(sections, 11, 2, 1))).toEqual([[], [10, 12], [20, 11]]);
        expect(items(withMovedItem(sections, 11, 0, 0))).toEqual([[11], [10, 12], [20]]);
    });

    it('moves a section and numbers all of them again', () => {
        expect(order(withMovedSection(sections, 2, 1))).toEqual([
            [0, 0],
            [2, 1],
            [1, 2],
        ]);
    });

    it('leaves everything alone when the row has gone', () => {
        expect(withMovedItem(sections, 99, 1, 0)).toBe(sections);
        expect(withMovedSection(sections, 99, 1)).toBe(sections);
    });

    it('changes and removes rows', () => {
        expect(withSection(sections, 1, { isVisible: false }).map(({ isVisible }) => isVisible)).toEqual([true, false, true]);
        expect(withItem(sections, 20, { isVisible: false })[2]?.items[0]?.isVisible).toBe(false);
        expect(items(withoutItem(sections, 11))).toEqual([[], [10, 12], [20]]);
        expect(order(withoutSection(sections, 1))).toEqual([
            [0, 0],
            [2, 1],
        ]);
    });
});

describe('the current section', () => {
    const course = { sections, highlightedSectionId: null, startsOn: '2026-10-04', today: '2026-10-04' };

    it('is the week that has today in it', () => {
        expect(currentSectionId(course)).toBe(1);
        expect(currentSectionId({ ...course, today: '2026-10-10' })).toBe(1);
        expect(currentSectionId({ ...course, today: '2026-10-11' })).toBe(2);
    });

    it('is nothing before the first week, after the last, or without weeks', () => {
        expect(currentSectionId({ ...course, today: '2026-10-03' })).toBeNull();
        expect(currentSectionId({ ...course, today: '2027-01-01' })).toBeNull();
        expect(currentSectionId({ ...course, startsOn: null })).toBeNull();
    });

    it('is the one the teacher marked, whatever the date', () => {
        expect(currentSectionId({ ...course, highlightedSectionId: 2 })).toBe(2);
    });
});

it('leaves empty filters and the first page out of an address', () => {
    expect(listUrl('/courses', { search: '', unit: null, page: 1 })).toBe('/courses');
    expect(listUrl('/courses', { search: 'a b', unit: 3, page: 2 })).toBe('/courses?search=a+b&unit=3&page=2');
});
