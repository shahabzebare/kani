/** What a Kurdish or Arabic keyboard types as "١٧٫٥" or "17,5" becomes "17.5". Anything else stays for the server to refuse. */
export function plainNumber(typed: string): string {
    return typed
        .trim()
        .replace(/[\u0660-\u0669\u06F0-\u06F9]/g, (digit) => String(digit.charCodeAt(0) & 0xf))
        .replace(/[٫,،]/g, '.');
}
