import { useRef, useState, type DragEvent, type ReactNode } from 'react';

import { useFormat, useT } from '@/i18n';
import { cx } from '@/lib/cx';

import { IconButton } from './Button';
import { Icon } from './Icon';
import { ProgressBar } from './Progress';

import './field.css';
import './file-upload.css';

interface FileDropProps {
    /** Such as ".pdf,.docx". */
    readonly accept: string;
    readonly maxBytes: number;
    /** The rule in words: "PDF or DOCX, up to 20 MB". Shown before anyone picks a file. */
    readonly rule: string;
    readonly multiple?: boolean;
    readonly onFiles: (files: readonly File[]) => void;
    /** Receives a message that names the file and the fix. */
    readonly onReject: (message: string) => void;
}

function matches(file: File, accept: string): boolean {
    const name = file.name.toLowerCase();

    return accept
        .split(',')
        .map((rule) => rule.trim().toLowerCase())
        .some((rule) => (rule.startsWith('.') ? name.endsWith(rule) : file.type.startsWith(rule.replace('*', ''))));
}

/** Checks type and size in the browser first. The server checks again. */
export function FileDrop({ accept, maxBytes, rule, multiple = false, onFiles, onReject }: FileDropProps): ReactNode {
    const t = useT();
    const { fileSize } = useFormat();
    const input = useRef<HTMLInputElement>(null);
    const [over, setOver] = useState(false);

    const take = (list: FileList | null): void => {
        const files = [...(list ?? [])].slice(0, multiple ? undefined : 1);
        const accepted = files.filter((file) => {
            if (!matches(file, accept)) {
                onReject(t('ui.file_wrong_type', { file: file.name, rule }));

                return false;
            }

            if (file.size > maxBytes) {
                onReject(t('ui.file_too_big', { file: file.name, size: fileSize(file.size), max: fileSize(maxBytes) }));

                return false;
            }

            return true;
        });

        if (accepted.length > 0) {
            onFiles(accepted);
        }
    };

    const onDrag = (event: DragEvent, isOver: boolean): void => {
        event.preventDefault();
        setOver(isOver);
    };

    return (
        <>
            <button
                type="button"
                className={cx('k-drop', over && 'k-drop--over')}
                onClick={() => input.current?.click()}
                onDragOver={(event) => {
                    onDrag(event, true);
                }}
                onDragLeave={(event) => {
                    onDrag(event, false);
                }}
                onDrop={(event) => {
                    onDrag(event, false);
                    take(event.dataTransfer.files);
                }}
            >
                <Icon name="upload" />
                <span className="k-drop__title">{t('ui.drop_file')}</span>
                <span>{rule}</span>
            </button>
            <input
                ref={input}
                hidden
                type="file"
                aria-label={t('ui.drop_file')}
                accept={accept}
                multiple={multiple}
                onChange={(event) => {
                    take(event.target.files);
                    event.target.value = '';
                }}
            />
        </>
    );
}

interface FileRowProps {
    readonly name: string;
    readonly bytes: number;
    /** 0 to 1 while uploading. */
    readonly progress?: number;
    readonly error?: string;
    readonly onRemove?: () => void;
}

export function FileRow({ name, bytes, progress, error, onRemove }: FileRowProps): ReactNode {
    const t = useT();
    const { fileSize } = useFormat();

    return (
        <div className="k-file">
            <Icon name="file" />
            <bdi dir="ltr" className="k-file__name">
                {name}
            </bdi>
            <bdi dir="ltr" className="k-file__size">
                {fileSize(bytes)}
            </bdi>
            {onRemove === undefined ? null : <IconButton icon="close" label={t('ui.remove_file', { file: name })} onClick={onRemove} />}
            {progress === undefined ? null : <ProgressBar label={t('ui.uploading', { file: name })} value={progress} />}
            {error === undefined ? null : (
                <span className="k-field__error" role="alert">
                    <Icon name="error" size="sm" />
                    {error}
                </span>
            )}
        </div>
    );
}
