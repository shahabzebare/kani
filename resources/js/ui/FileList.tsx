import type { ReactNode } from 'react';

import { useFormat, useT } from '@/i18n';

import { Icon } from './Icon';
import type { UploadedFile } from './UploadField';

import './file-upload.css';

/** Files to read, each with a link that opens it and one that downloads it. */
export function FileList({ files }: { readonly files: readonly UploadedFile[] }): ReactNode {
    const t = useT();
    const { fileSize } = useFormat();

    return (
        <ul className="k-file-list">
            {files.map(({ id, name, sizeBytes, canPreview, url }) => (
                <li key={id}>
                    <Icon name="file" />
                    {canPreview ? (
                        <a className="k-file-list__name" href={url} target="_blank" rel="noopener">
                            <bdi dir="ltr">{name}</bdi>
                        </a>
                    ) : (
                        <bdi dir="ltr" className="k-file-list__name">
                            {name}
                        </bdi>
                    )}
                    <bdi dir="ltr" className="k-file-list__size">
                        {fileSize(sizeBytes)}
                    </bdi>
                    <a className="k-icon-btn" href={`${url}?download=1`} aria-label={t('ui.download_file', { file: name })}>
                        <Icon name="download" />
                    </a>
                </li>
            ))}
        </ul>
    );
}
