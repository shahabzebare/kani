/**
 * Where the arrow, Home and End keys move in a list, or null for any other key.
 * Wraps at both ends.
 */
export function nextIndex(key: string, current: number, length: number): number | null {
    if (length === 0) {
        return null;
    }

    switch (key) {
        case 'ArrowDown':
            return (current + 1) % length;
        case 'ArrowUp':
            return current <= 0 ? length - 1 : current - 1;
        case 'Home':
            return 0;
        case 'End':
            return length - 1;
        default:
            return null;
    }
}

/** Left and right follow the reading direction, so "right" goes back in right-to-left pages. */
export function toVerticalKey(key: string, dir: 'ltr' | 'rtl'): string {
    if (key === 'ArrowRight') {
        return dir === 'rtl' ? 'ArrowUp' : 'ArrowDown';
    }

    if (key === 'ArrowLeft') {
        return dir === 'rtl' ? 'ArrowDown' : 'ArrowUp';
    }

    return key;
}
