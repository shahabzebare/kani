import { useState, type ReactNode } from 'react';

import { FilterChips, Stack, type UploadedFile } from '@/ui';

import { useAssignmentT } from './words';

import './assignment.css';

const isPicture = ({ mimeType }: UploadedFile): boolean => mimeType.startsWith('image/');
/** Some browsers, most of them on phones, can't show a PDF inside a page. The link above opens it there. */
const canShow = (file: UploadedFile): boolean => file.canPreview && (isPicture(file) || (file.mimeType === 'application/pdf' && navigator.pdfViewerEnabled));

/** Shows pictures and PDF files next to the grade. */
export function FilePreview({ files }: { readonly files: readonly UploadedFile[] }): ReactNode {
    const t = useAssignmentT();
    const shown = files.filter(canShow);
    const [chosen, setChosen] = useState<string>();
    const file = shown.find(({ id }) => id === chosen) ?? shown[0];

    if (file === undefined) {
        return null;
    }

    return (
        <Stack gap={3}>
            {shown.length === 1 ? null : (
                <FilterChips label={t('assignments.grader.preview')} value={file.id} options={shown.map(({ id, name }) => ({ value: id, label: name }))} onChange={setChosen} />
            )}
            {isPicture(file) ? (
                <img className="k-preview-picture" src={file.url} alt={file.name} loading="lazy" />
            ) : (
                // Not an iframe: browsers don't open their PDF reader in a sandbox.
                <object className="k-preview-document" type="application/pdf" data={file.url} aria-label={file.name} />
            )}
        </Stack>
    );
}
