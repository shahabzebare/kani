import { token } from '@/lib/upload';

/** ActivationSlipData on the server. */
export interface Slip {
    readonly name: string;
    readonly username: string;
    readonly code: string;
}

/** PrintedSheetData on the server. */
export interface PrintedSheet {
    readonly slips: readonly Slip[];
    readonly skipped: number;
    readonly expiresAt: string;
    readonly prints: number;
}

function isPrinted(value: unknown): value is PrintedSheet {
    return typeof value === 'object' && value !== null && 'slips' in value && Array.isArray(value.slips);
}

/**
 * Makes the codes of a sheet. They exist only in the answer, never in the page's props, so the browser's history
 * doesn't keep them.
 *
 * "changed" means that somebody else made slips for it since the page was opened.
 */
export async function printSheet(url: string, prints: number): Promise<PrintedSheet | 'changed' | 'failed'> {
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': token() },
            body: JSON.stringify({ prints }),
            cache: 'no-store',
        });

        if (response.status === 409) {
            return 'changed';
        }

        const sheet: unknown = await response.json();

        return response.ok && isPrinted(sheet) ? sheet : 'failed';
    } catch {
        return 'failed';
    }
}
