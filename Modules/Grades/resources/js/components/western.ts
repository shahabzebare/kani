const digits = '٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹';

/** A number as people here type it, with Western, Arabic or Persian digits. Anything else counts as 0. */
export function typedNumber(text: string): number {
    const western = Array.from(text, (letter) => {
        const place = digits.indexOf(letter);

        return place === -1 ? letter : String(place % 10);
    });

    return Number(western.join('').replace('٫', '.')) || 0;
}
