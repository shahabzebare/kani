<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Data\LateRulesData;
use Modules\Assignments\Data\LateStepData;
use Modules\Assignments\Enums\LateRulesScope;
use Modules\Assignments\Models\Assignment;
use Modules\Assignments\Models\LatePenaltyPolicy;
use Modules\Assignments\Models\LatePenaltyStep;
use Modules\Assignments\ReadModels\CoursePlaces;
use Modules\Users\Contracts\OrgUnitDirectory;

/**
 * Finds the late rules that apply: those of the assignment, or else of its course, its department, its college and at
 * last the university.
 */
final readonly class LateRules
{
    public function __construct(
        private OrgUnitDirectory $orgUnits,
        private CoursePlaces $places,
    ) {}

    /**
     * Null when late work loses nothing.
     */
    public function of(Assignment $assignment): ?LatePenaltyPolicy
    {
        return $assignment->late_penalty_enabled
            ? $this->nearest($this->places->orgUnitOf($assignment->course_id), $assignment->course_id, $assignment->id)
            : null;
    }

    /**
     * One query, plus one for the steps.
     */
    public function nearest(int $orgUnitId, ?int $courseId = null, ?int $assignmentId = null): ?LatePenaltyPolicy
    {
        return $this->around($orgUnitId, $courseId, $assignmentId)[0] ?? null;
    }

    /**
     * All rules that reach a place, the nearest first.
     *
     * @param  int|null  $orgUnitId  null for the whole university
     * @return list<LatePenaltyPolicy>
     */
    public function around(?int $orgUnitId, ?int $courseId = null, ?int $assignmentId = null): array
    {
        $units = $this->withParents($orgUnitId);
        $distance = array_flip($units);

        $policies = LatePenaltyPolicy::query()->around($assignmentId, $courseId, $units)->with('steps')->get()->all();

        usort($policies, fn (LatePenaltyPolicy $first, LatePenaltyPolicy $second): int => $this->distance($first, $distance) <=> $this->distance($second, $distance));

        return $policies;
    }

    public function describe(LatePenaltyPolicy $policy): LateRulesData
    {
        $unit = $policy->org_unit_id;

        return new LateRulesData(
            scope: match (true) {
                $policy->assignment_id !== null => LateRulesScope::Assignment,
                $policy->course_id !== null => LateRulesScope::Course,
                $unit !== null => LateRulesScope::Unit,
                default => LateRulesScope::University,
            },
            unit: $unit === null ? null : ($this->orgUnits->findMany([$unit])[$unit]->name ?? null),
            steps: array_values(array_map(
                fn (LatePenaltyStep $step): LateStepData => new LateStepData($step->late_up_to, $step->penalty_percent),
                $policy->steps->all(),
            )),
        );
    }

    /**
     * @param  array<int, int>  $units  how far each unit is from the course, keyed by unit id
     */
    private function distance(LatePenaltyPolicy $policy, array $units): int
    {
        return match (true) {
            $policy->assignment_id !== null => -2,
            $policy->course_id !== null => -1,
            $policy->org_unit_id !== null => $units[$policy->org_unit_id],
            default => count($units),
        };
    }

    /**
     * @return list<int> the unit, then its parent, up to the university
     */
    private function withParents(?int $orgUnitId): array
    {
        $ids = [];

        for ($id = $orgUnitId; $id !== null; $id = $this->orgUnits->findMany([$id])[$id]->parentId ?? null) {
            $ids[] = $id;
        }

        return $ids;
    }
}
