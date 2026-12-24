<?php

declare(strict_types=1);

namespace Modules\Questions\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Questions\Enums\ImportItemStatus;
use Modules\Questions\Models\ImportItem;

/**
 * @extends Builder<ImportItem>
 */
final class ImportItemQuery extends Builder
{
    public function ofBatch(int $batchId): self
    {
        return $this->where('batch_id', $batchId);
    }

    public function wanted(): self
    {
        return $this->where('is_wanted', true);
    }

    /**
     * @return array<string, int> how many questions have each status, without those that no question has
     */
    public function countsByStatus(): array
    {
        return $this->countsBy('status');
    }

    /**
     * @return array<string, int> how many questions there are of each type that Kani doesn't have, as Moodle calls them
     */
    public function unsupportedTypes(): array
    {
        return $this->where('status', ImportItemStatus::Unsupported)->countsBy('source_type');
    }

    /**
     * @param  'status'|'source_type'  $column
     * @return array<string, int>
     */
    private function countsBy(string $column): array
    {
        $counts = [];

        foreach ($this->toBase()->select($column)->selectRaw('count(*) AS questions')->groupBy($column)->orderBy($column)->pluck('questions', $column) as $value => $count) {
            $counts[(string) $value] = is_numeric($count) ? (int) $count : 0;
        }

        return $counts;
    }
}
