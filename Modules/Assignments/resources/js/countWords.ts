const named: Readonly<Record<string, string>> = { amp: '&', lt: '<', gt: '>', quot: '"', apos: "'", nbsp: '\u00A0' };

/** Entities that the editor writes. Anything else stays as it is, which is still part of a word. */
function decode(text: string): string {
    return text.replace(/&(?:#(\d+)|([a-z]+));/g, (entity, code: string | undefined, name: string | undefined) =>
        code === undefined ? (named[name ?? ''] ?? entity) : String.fromCodePoint(Number(code)),
    );
}

/** Counts words the way WordCounter does on the server. tests/fixtures/word-counts.json keeps the two the same. */
export function countWords(html: string | null): number {
    // Words in two paragraphs or table cells are never one word.
    const spaced = (html ?? '').replace(/<br ?\/?>|<\/(?:p|h[2-4]|li|blockquote|t[dh]|pre)>|<hr ?\/?>/g, ' ').replace(/<[^>]*>/g, '');

    // The zero-width non-joiner is part of many Kurdish words, so it separates nothing.
    return decode(spaced)
        .split(/[\p{Z}\p{Cc}\u2013\u2014]+/u)
        .filter((word) => word !== '').length;
}
