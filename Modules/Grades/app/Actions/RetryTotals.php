<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Grades\Models\Gradebook;
use Modules\Grades\Services\Gradebooks;

/**
 * Calculates the totals again after it failed.
 */
final readonly class RetryTotals
{
    public function __construct(private Gradebooks $gradebooks) {}

    public function handle(int $courseId): void
    {
        DB::transaction(function () use ($courseId): void {
            Gradebook::query()->whereKey($courseId)->update(['results_error' => null]);
            $this->gradebooks->changed($courseId);
        });
    }
}
