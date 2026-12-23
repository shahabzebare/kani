<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\LatePenaltyPolicy;
use Modules\Assignments\Models\LatePenaltyStep;
use Modules\Grades\Contracts\ActivityColumns;

/**
 * Copies the settings of an assignment to a new item, never the work or the grades.
 */
final readonly class DuplicateAssignment
{
    public function __construct(private ActivityColumns $columns) {}

    /**
     * @param  array<string, string>  $fileIds  new file id, keyed by the old one
     */
    public function handle(int $fromId, int $toId, array $fileIds): void
    {
        $assignment = Assignment::query()->findOrFail($fromId);

        $copy = $assignment->replicate(['type']);
        $copy->fill([
            'id' => $toId,
            'instructions' => $assignment->instructions === null ? null : strtr($assignment->instructions, $fileIds),
        ])->save();

        $this->columns->copy($fromId, $toId);

        $policy = LatePenaltyPolicy::query()->where('assignment_id', $fromId)->with('steps')->first();

        if ($policy instanceof LatePenaltyPolicy) {
            $copiedPolicy = LatePenaltyPolicy::query()->create(['assignment_id' => $toId]);
            $policy->steps->each(fn (LatePenaltyStep $step) => $step->replicate()->fill(['policy_id' => $copiedPolicy->id])->save());
        }
    }
}
