<?php

declare(strict_types=1);

namespace Modules\Files\Services;

use Illuminate\Container\Attributes\Tag;
use Modules\Files\Contracts\GrantsFileAccess;
use Modules\Files\Enums\ScanStatus;
use Modules\Files\Models\File;

final readonly class FileAccess
{
    /**
     * @param  iterable<GrantsFileAccess>  $grants
     */
    public function __construct(#[Tag(GrantsFileAccess::class)] private iterable $grants) {}

    public function canOpen(File $file, int $userId): bool
    {
        if ($file->blob->scan_status === ScanStatus::Infected) {
            return false;
        }

        if ($file->linked_as === null) {
            return $file->uploaded_by === $userId;
        }

        foreach ($this->grants as $grant) {
            if ($grant->linkedAs() === $file->linked_as) {
                return $grant->canOpen($file->id, $userId);
            }
        }

        return false;
    }
}
