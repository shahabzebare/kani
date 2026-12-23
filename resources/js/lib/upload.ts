/** FileData on the server. */
export interface UploadedFile {
    readonly id: string;
    readonly name: string;
    readonly sizeBytes: number;
    readonly mimeType: string;
    readonly canPreview: boolean;
    readonly url: string;
}

interface UploadOptions {
    /** 0 to 1. */
    readonly onProgress?: (progress: number) => void;
    readonly signal?: AbortSignal;
}

export function token(): string {
    const cookie = document.cookie.split('; ').find((entry) => entry.startsWith('XSRF-TOKEN='));

    return decodeURIComponent(cookie?.slice('XSRF-TOKEN='.length) ?? '');
}

function isUploadedFile(value: unknown): value is UploadedFile {
    return typeof value === 'object' && value !== null && 'id' in value && 'url' in value;
}

function reason(value: unknown): string {
    return typeof value === 'object' && value !== null && 'message' in value && typeof value.message === 'string' ? value.message : '';
}

/**
 * Sends one file to the server, which keeps it for a day until a form saves its id.
 *
 * Rejects with an Error whose message is the server's reason, already translated, or empty when the connection failed.
 */
export function uploadFile(file: File, { onProgress, signal }: UploadOptions = {}): Promise<UploadedFile> {
    return new Promise((resolve, reject) => {
        // fetch can't report how much has been sent.
        const request = new XMLHttpRequest();
        const body = new FormData();
        body.append('file', file);

        request.responseType = 'json';
        request.upload.addEventListener('progress', (event) => {
            onProgress?.(event.loaded / Math.max(1, event.total));
        });
        request.addEventListener('load', () => {
            const answer: unknown = request.response;

            if (request.status === 201 && isUploadedFile(answer)) {
                resolve(answer);
            } else {
                reject(new Error(request.status === 422 ? reason(answer) : ''));
            }
        });
        request.addEventListener('error', () => {
            reject(new Error(''));
        });
        signal?.addEventListener('abort', () => {
            request.abort();
        });

        request.open('POST', '/files');
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('X-XSRF-TOKEN', token());
        request.send(body);
    });
}
