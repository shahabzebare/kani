<?php

declare(strict_types=1);

namespace Modules\Files\Services;

use Modules\Files\Data\FileData;
use Modules\Files\Models\File;

final readonly class DescribeFile
{
    /**
     * Types that can't run code in the page. HTML, SVG and XML can, so they are never on this list.
     */
    private const array PREVIEW_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'video/mp4',
        'video/webm',
        'audio/mpeg',
        'audio/mp4',
        'audio/x-m4a',
        'audio/ogg',
        'audio/wav',
        'audio/x-wav',
    ];

    public function describe(File $file): FileData
    {
        return new FileData(
            id: $file->id,
            name: $file->name,
            sizeBytes: $file->blob->size_bytes,
            mimeType: $file->blob->mime_type,
            canPreview: $this->canPreview($file->blob->mime_type),
            url: route('files.show', $file->id, absolute: false),
            createdAt: $file->created_at,
        );
    }

    public function canPreview(string $mimeType): bool
    {
        return in_array($mimeType, self::PREVIEW_TYPES, true);
    }
}
