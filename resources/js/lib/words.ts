/** Counts the words of a plain text. The zero-width non-joiner is part of many Kurdish words, so it separates nothing. */
export function countWords(text: string): number {
    return text.split(/[\p{Z}\p{Cc}\u2013\u2014]+/u).filter((word) => word !== '').length;
}
