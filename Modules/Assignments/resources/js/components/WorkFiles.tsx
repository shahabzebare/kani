import type { ReactNode } from 'react';

import { useFormat } from '@/i18n';
import { Icon, type UploadedFile } from '@/ui';

import { useAssignmentT } from './words';

import './assignment.css';

/** Files to read, each with a link that opens it and one that downloads it. */
export function WorkFiles({ files }: { readonly files: readonly UploadedFile[] }): ReactNode {
    const t = useAssignmentT();
    const { fileSize } = useFormat();

    return (
        <ul className="k-work-files">
            {files.map(({ id, name, sizeBytes, canPreview, url }) => (
                <li key={id}>
                    <Icon name="file" />
                    {canPreview ? (
                        <a className="k-work-files__name" href={url} target="_blank" rel="noopener">
                            <bdi dir="ltr">{name}</bdi>
                        </a>
                    ) : (
                        <bdi dir="ltr" className="k-work-files__name">
                            {name}
                        </bdi>
                    )}
                    <bdi dir="ltr" className="k-work-files__size">
                        {fileSize(sizeBytes)}
                    </bdi>
                    <a className="k-icon-btn" href={`${url}?download=1`} aria-label={t('assignments.files.download', { file: name })}>
                        <Icon name="download" />
                    </a>
                </li>
            ))}
        </ul>
    );
}
