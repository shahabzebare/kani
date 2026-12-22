<?php

declare(strict_types=1);

namespace Modules\Files\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Files\Models\File;

/**
 * @extends Builder<File>
 */
final class FileQuery extends Builder
{
    /**
     * Uploads of this person that no form has saved yet.
     */
    public function uploadsOf(int $userId): self
    {
        return $this->where('uploaded_by', $userId)->where('expires_at', '>', now());
    }

    public function expired(): self
    {
        return $this->where('expires_at', '<=', now());
    }
}
