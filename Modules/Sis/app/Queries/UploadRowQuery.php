<?php

declare(strict_types=1);

namespace Modules\Sis\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Sis\Enums\RowStatus;
use Modules\Sis\Models\UploadRow;

/**
 * @extends Builder<UploadRow>
 */
final class UploadRowQuery extends Builder
{
    public function of(int $uploadId): self
    {
        return $this->where('upload_id', $uploadId);
    }

    public function inOrder(): self
    {
        return $this->orderBy('row_number');
    }

    /**
     * Rows that count, with something that staff should know.
     */
    public function withWarnings(): self
    {
        return $this->where('status', '<>', RowStatus::Error)->whereRaw("notes <> '[]'");
    }

    /**
     * @return array<string, int> how many rows have each status, without those that no row has
     */
    public function countsByStatus(): array
    {
        $counts = [];

        foreach ($this->toBase()->whereNotNull('status')->select('status')->selectRaw('count(*) AS people')->groupBy('status')->pluck('people', 'status') as $status => $count) {
            $counts[(string) $status] = is_numeric($count) ? (int) $count : 0;
        }

        return $counts;
    }

    /**
     * Writes what is known about checked or saved rows.
     *
     * @param  list<array<string, mixed>>  $rows  with every column
     */
    public function store(array $rows): void
    {
        $this->upsert($rows, ['upload_id', 'row_number'], ['person', 'status', 'notes', 'changes', 'fingerprint', 'user_id']);
    }
}
