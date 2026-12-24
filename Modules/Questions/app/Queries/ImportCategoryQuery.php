<?php

declare(strict_types=1);

namespace Modules\Questions\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Questions\Models\ImportCategory;

/**
 * @extends Builder<ImportCategory>
 */
final class ImportCategoryQuery extends Builder
{
    public function ofBatch(int $batchId): self
    {
        return $this->where('batch_id', $batchId);
    }
}
