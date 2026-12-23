const zeros = [0x660, 0x6f0] as const;

/**
 * Reads a grade the way ReadPoints does on the server: "17.5", "17,5" or "١٧٫٥".
 * Null is an empty box. Undefined is something that is not a grade.
 */
export function readPoints(typed: string, maxPoints: number): number | null | undefined {
    const text = typed
        .trim()
        .replace(/[\u0660-\u0669\u06F0-\u06F9]/g, (digit) => {
            const code = digit.charCodeAt(0);

            return String(code - (code < zeros[1] ? zeros[0] : zeros[1]));
        })
        .replace(/[٫,،]/g, '.');

    if (text === '') {
        return null;
    }

    return /^\d{1,4}(?:\.\d{0,2})?$/.test(text) && Number(text) <= maxPoints ? Number(text) : undefined;
}
