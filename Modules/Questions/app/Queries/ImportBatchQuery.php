<?php

declare(strict_types=1);

namespace Modules\Questions\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Models\ImportBatch;

/**
 * @extends Builder<ImportBatch>
 */
final class ImportBatchQuery extends Builder
{
    public function inBank(int $bankId): self
    {
        return $this->where('bank_id', $bankId);
    }

    /**
     * Locks the import when it is at this step, and finds nothing when somebody else was faster.
     */
    public function lockedAt(int $id, ImportStatus $status): ?ImportBatch
    {
        return $this->whereKey($id)->where('status', $status)->lockForUpdate()->first();
    }
}
