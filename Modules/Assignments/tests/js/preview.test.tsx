import { fireEvent, screen } from '@testing-library/react';
import { afterEach, expect, it, vi } from 'vitest';

import type { UploadedFile } from '@/ui';

import { renderPage } from '../../../../tests/js/render';
import { FilePreview } from '../../resources/js/components/FilePreview';

const file = { sizeBytes: 10, canPreview: true };
const files: readonly UploadedFile[] = [
    { ...file, id: 'a', name: 'schema.pdf', mimeType: 'application/pdf', url: '/files/a' },
    { ...file, id: 'b', name: 'photo.jpg', mimeType: 'image/jpeg', url: '/files/b' },
    { ...file, id: 'c', name: 'notes.docx', mimeType: 'application/msword', url: '/files/c', canPreview: false },
];

afterEach(() => {
    vi.unstubAllGlobals();
});

it('switches between the files that a browser can show', async () => {
    vi.stubGlobal('navigator', { pdfViewerEnabled: true });
    const { container } = await renderPage(<FilePreview files={files} />);

    expect(container.querySelector('object')?.getAttribute('data')).toBe('/files/a');
    expect(screen.queryByRole('button', { name: 'notes.docx' })).toBeNull();
    fireEvent.click(screen.getByRole('button', { name: 'photo.jpg' }));
    expect(screen.getByRole('img', { name: 'photo.jpg' }).getAttribute('src')).toBe('/files/b');
});

it('leaves a PDF to its link where the browser has no reader', async () => {
    vi.stubGlobal('navigator', { pdfViewerEnabled: false });
    const { container } = await renderPage(<FilePreview files={files.slice(0, 1)} />);

    expect(container.querySelector('object')).toBeNull();
});
