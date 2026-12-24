<?php

declare(strict_types=1);

namespace Modules\Assignments\Actions;

use Modules\Assignments\Jobs\RunRecalculatePenalties;
use Modules\Assignments\ReadModels\CoursePlaces;
use Modules\Assignments\Services\LateRulesPlace;
use Modules\Users\Contracts\OrgUnitDirectory;

/**
 * Queues new penalties for every assignment that the late rules of a place could reach.
 */
final readonly class RecalculateUnder
{
    public function __construct(
        private CoursePlaces $places,
        private OrgUnitDirectory $orgUnits,
    ) {}

    public function handle(LateRulesPlace $place): void
    {
        $ids = match (true) {
            $place->assignmentId !== null => [$place->assignmentId],
            $place->courseId !== null => $this->places->penalisedAssignments(courseId: $place->courseId),
            $place->orgUnitId !== null => $this->places->penalisedAssignments($this->orgUnits->withDescendants($place->orgUnitId)),
            default => $this->places->penalisedAssignments(),
        };

        foreach ($ids as $id) {
            dispatch(new RunRecalculatePenalties($id))->afterCommit();
        }
    }
}
