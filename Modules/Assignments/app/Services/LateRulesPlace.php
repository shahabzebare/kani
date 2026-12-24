<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Enums\LateRulesScope;

/**
 * One place that can have late rules of its own.
 */
final readonly class LateRulesPlace
{
    private function __construct(
        public LateRulesScope $scope,
        public ?int $orgUnitId = null,
        public ?int $courseId = null,
        public ?int $assignmentId = null,
    ) {}

    public static function at(LateRulesScope $scope, int $id): self
    {
        return match ($scope) {
            LateRulesScope::University => new self($scope),
            LateRulesScope::Unit => new self($scope, orgUnitId: $id),
            LateRulesScope::Course => new self($scope, courseId: $id),
            LateRulesScope::Assignment => new self($scope, assignmentId: $id),
        };
    }

    /**
     * 0 for the whole university.
     */
    public function id(): int
    {
        return $this->assignmentId ?? $this->courseId ?? $this->orgUnitId ?? 0;
    }

    /**
     * @return array<string, int|null> the columns of late_penalty_policies that name the place
     */
    public function columns(): array
    {
        return [
            'org_unit_id' => $this->orgUnitId,
            'course_id' => $this->courseId,
            'assignment_id' => $this->assignmentId,
        ];
    }
}
