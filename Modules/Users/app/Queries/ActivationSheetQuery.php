<?php

declare(strict_types=1);

namespace Modules\Users\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Users\Models\ActivationSheet;

/**
 * @extends Builder<ActivationSheet>
 */
final class ActivationSheetQuery extends Builder
{
    /**
     * @return array<int, int> the ids, keyed by the sheet's number
     */
    public function idsOf(int $runId): array
    {
        $ids = [];

        foreach ($this->where('run_id', $runId)->get(['id', 'number']) as $sheet) {
            $ids[$sheet->number] = $sheet->id;
        }

        return $ids;
    }
}
