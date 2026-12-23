import { useRef, useState, type ReactNode } from 'react';

import { useFormat, useT } from '@/i18n';
import { uploadFile, type UploadedFile } from '@/lib/upload';

import { FileDrop, FileRow } from './FileUpload';
import { Icon } from './Icon';
import { Stack } from './Layout';

export type { UploadedFile } from '@/lib/upload';

interface Upload {
    readonly key: string;
    readonly name: string;
    readonly bytes: number;
    readonly progress?: number;
    readonly error?: string;
    readonly file?: UploadedFile;
}

export interface Uploads {
    readonly items: readonly Upload[];
    /** The files that are on the server, in order. Send their ids with the form. */
    readonly files: readonly UploadedFile[];
    /** Keep the save button disabled while this is true. */
    readonly busy: boolean;
    readonly add: (files: readonly File[]) => void;
    readonly remove: (key: string) => void;
}

function stored(file: UploadedFile): Upload {
    return { key: file.id, name: file.name, bytes: file.sizeBytes, file };
}

/** Uploads files as soon as they are chosen, so that saving the form is quick. */
export function useUploads({ initial = [], multiple = false }: { readonly initial?: readonly UploadedFile[]; readonly multiple?: boolean } = {}): Uploads {
    const t = useT();
    const [items, setItems] = useState<readonly Upload[]>(() => initial.map(stored));
    const running = useRef(new Map<string, AbortController>());
    const count = useRef(0);

    const change = (key: string, next: (upload: Upload) => Upload): void => {
        setItems((current) => current.map((upload) => (upload.key === key ? next(upload) : upload)));
    };

    const start = (file: File): Upload => {
        count.current += 1;
        const key = `new-${count.current}`;
        const controller = new AbortController();
        running.current.set(key, controller);

        uploadFile(file, {
            signal: controller.signal,
            onProgress: (progress) => {
                change(key, (upload) => ({ ...upload, progress }));
            },
        })
            .then(
                (saved) => {
                    change(key, () => ({ ...stored(saved), key }));
                },
                (error: unknown) => {
                    const reason = error instanceof Error && error.message !== '' ? error.message : t('ui.upload_failed');
                    change(key, ({ name, bytes }) => ({ key, name, bytes, error: reason }));
                },
            )
            .finally(() => running.current.delete(key));

        return { key, name: file.name, bytes: file.size, progress: 0 };
    };

    return {
        items,
        files: items.flatMap(({ file }) => (file === undefined ? [] : [file])),
        busy: items.some(({ progress }) => progress !== undefined),
        add: (files) => {
            const started = files.map(start);
            setItems((current) => (multiple ? [...current, ...started] : started));
        },
        remove: (key) => {
            running.current.get(key)?.abort();
            setItems((current) => current.filter((upload) => upload.key !== key));
        },
    };
}

interface UploadFieldProps {
    readonly uploads: Uploads;
    readonly maxBytes: number;
    readonly multiple?: boolean;
    /** Such as ".pdf,.docx". Leave it out for any type. */
    readonly accept?: string;
    /** The rule in words, when `accept` is set. */
    readonly rule?: string;
    readonly error?: string | undefined;
}

/** A place to drop files, and the files that are there. */
export function UploadField({ uploads, maxBytes, multiple = false, accept = '', rule, error }: UploadFieldProps): ReactNode {
    const t = useT();
    const { fileSize } = useFormat();
    const [rejected, setRejected] = useState<string>();
    const problem = rejected ?? error;

    return (
        <Stack gap={2}>
            <FileDrop
                accept={accept}
                maxBytes={maxBytes}
                multiple={multiple}
                rule={rule ?? t('ui.any_file', { max: fileSize(maxBytes) })}
                onFiles={(files) => {
                    setRejected(undefined);
                    uploads.add(files);
                }}
                onReject={setRejected}
            />
            {problem === undefined || problem === '' ? null : (
                <span className="k-field__error" role="alert">
                    <Icon name="error" size="sm" />
                    {problem}
                </span>
            )}
            {uploads.items.map(({ key, name, bytes, progress, error: failed }) => (
                <FileRow
                    key={key}
                    name={name}
                    bytes={bytes}
                    {...(progress === undefined ? {} : { progress })}
                    {...(failed === undefined ? {} : { error: failed })}
                    onRemove={() => {
                        uploads.remove(key);
                    }}
                />
            ))}
        </Stack>
    );
}
