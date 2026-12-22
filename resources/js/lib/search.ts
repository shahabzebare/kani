const lookAlikes: Readonly<Record<string, string>> = {
    ي: 'ی',
    ى: 'ی',
    ئ: 'ی',
    ێ: 'ی',
    ك: 'ک',
    ه: 'ە',
    ة: 'ە',
    ھ: 'ە',
    أ: 'ا',
    إ: 'ا',
    آ: 'ا',
    ؤ: 'و',
    ۆ: 'و',
    ڕ: 'ر',
    ڵ: 'ل',
    ı: 'i',
};

/**
 * Makes text comparable: Arabic and Kurdish look-alike letters are equal, accents and
 * joining marks are ignored, and Eastern digits match Western ones.
 */
export function foldText(text: string): string {
    return text
        .toLowerCase()
        .replace(/\p{L}/gu, (letter) => lookAlikes[letter] ?? letter)
        .normalize('NFD')
        .replace(/\p{Mn}|\u200C|\u200D|\u0640/gu, '')
        .replace(/[٠-٩]/g, (digit) => String(digit.charCodeAt(0) - 0x0660))
        .replace(/[۰-۹]/g, (digit) => String(digit.charCodeAt(0) - 0x06f0));
}

/** True when every word of the query appears in the text. */
export function matchesSearch(text: string, query: string): boolean {
    const folded = foldText(text);

    return foldText(query)
        .split(/\s+/)
        .every((word) => folded.includes(word));
}
