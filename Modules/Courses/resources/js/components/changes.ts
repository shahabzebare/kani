import type { OutlineItem, OutlineSection } from './types';

/*
 * How the course page looks after a change, so that it can be shown before the server
 * answers. Places count the other rows only, as they do on the server.
 */

type Sections = readonly OutlineSection[];

function insert<Row>(rows: readonly Row[], row: Row, place: number): readonly Row[] {
    return [...rows.slice(0, place), row, ...rows.slice(place)];
}

function numbered(sections: Sections): Sections {
    return sections.map((section, number) => ({ ...section, number }));
}

export function withSection(sections: Sections, id: number, change: Partial<OutlineSection>): Sections {
    return sections.map((section) => (section.id === id ? { ...section, ...change } : section));
}

export function withItem(sections: Sections, id: number, change: Partial<OutlineItem>): Sections {
    return sections.map((section) => ({ ...section, items: section.items.map((item) => (item.id === id ? { ...item, ...change } : item)) }));
}

export function withoutSection(sections: Sections, id: number): Sections {
    return numbered(sections.filter((section) => section.id !== id));
}

export function withoutItem(sections: Sections, id: number): Sections {
    return sections.map((section) => ({ ...section, items: section.items.filter((item) => item.id !== id) }));
}

export function withMovedItem(sections: Sections, id: number, sectionId: number, place: number): Sections {
    const moved = sections.flatMap(({ items }) => items).find((item) => item.id === id);

    if (moved === undefined) {
        return sections;
    }

    return withoutItem(sections, id).map((section) => (section.id === sectionId ? { ...section, items: insert(section.items, moved, place) } : section));
}

export function withMovedSection(sections: Sections, id: number, place: number): Sections {
    const moved = sections.find((section) => section.id === id);

    return moved === undefined
        ? sections
        : numbered(
              insert(
                  sections.filter((section) => section.id !== id),
                  moved,
                  place,
              ),
          );
}
