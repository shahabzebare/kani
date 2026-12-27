/** The same letters as FoldedSearchText on the server. tests/search-text.json checks both. */
const lookAlikes: Readonly<Record<string, string>> = {
    أ: 'ا',
    إ: 'ا',
    آ: 'ا',
    ٱ: 'ا',
    ى: 'ی',
    ي: 'ی',
    ێ: 'ی',
    ئ: 'ی',
    ك: 'ک',
    ة: 'ه',
    ە: 'ه',
    ھ: 'ه',
    ؤ: 'و',
    ۆ: 'و',
    ڕ: 'ر',
    ڵ: 'ل',
    ڤ: 'ف',
    ء: '',
    ı: 'i',
};

/**
 * Makes text comparable: Arabic and Kurdish look-alike letters are equal, accents and
 * joining marks are ignored, and Eastern digits match Western ones.
 */
export function foldText(text: string): string {
    return text
        .normalize('NFKC')
        .toLowerCase()
        .replace(/\u0640|[\u200B-\u200F]|\uFEFF|['’‘ʼʿʾ`]/gu, '')
        .replace(/(?<![\p{L}\p{Mn}])ئ(?=\p{L})/gu, '')
        .replace(/\p{L}/gu, (letter) => lookAlikes[letter] ?? letter)
        .replace(/و{2,}/gu, 'و')
        .normalize('NFD')
        .replace(/\p{Mn}/gu, '')
        .replace(/[٠-٩]/g, (digit) => String(digit.charCodeAt(0) - 0x0660))
        .replace(/[۰-۹]/g, (digit) => String(digit.charCodeAt(0) - 0x06f0))
        .replace(/\s+/gu, ' ')
        .trim();
}

/** True when every word of the query appears in the text. */
export function matchesSearch(text: string, query: string): boolean {
    const folded = foldText(text);

    return foldText(query)
        .split(/[\s\p{Pd}]+/u)
        .every((word) => folded.includes(word));
}
