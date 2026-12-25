<?php

declare(strict_types=1);

namespace Modules\Sis\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Sis\Enums\UploadStatus;
use Modules\Sis\Models\Upload;

/**
 * @extends Builder<Upload>
 */
final class UploadQuery extends Builder
{
    /**
     * Locks the upload when it is at one of these steps, and finds nothing when somebody else was faster.
     */
    public function lockedAt(int $id, UploadStatus ...$steps): ?Upload
    {
        return $this->whereKey($id)->whereIn('status', $steps)->lockForUpdate()->first();
    }

    public function newestFirst(): self
    {
        return $this->latest()->orderByDesc('id');
    }
}
