<?php

declare(strict_types=1);

namespace Modules\Assignments\Services;

use Modules\Assignments\Data\LateRulesPlaceData;
use Modules\Assignments\Enums\LateRulesScope;
use Modules\Assignments\Models\LatePenaltyPolicy;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\CourseAccessData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Data\OrgUnitSummaryData;
use Modules\Users\Data\Reach;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Who may set late rules where, and what the pages for it show.
 *
 * Whoever sets the rules of a course's settings also sets its late rules: teachers for their course and its
 * assignments, the course office for its units.
 */
final readonly class LateRulesPages
{
    public function __construct(
        private CurrentUser $user,
        private CourseAccess $access,
        private CourseHeader $header,
        private OpenAssignments $assignments,
        private OrgUnitDirectory $orgUnits,
        private LateRules $lateRules,
    ) {}

    public function open(LateRulesScope $scope, int $id): OpenLateRules
    {
        $place = LateRulesPlace::at($scope, $id);

        return match ($scope) {
            LateRulesScope::University => $this->university($place),
            LateRulesScope::Unit => $this->unit($place, $id),
            LateRulesScope::Course => $this->course($place, $id),
            LateRulesScope::Assignment => $this->assignment($place, $id),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function props(OpenLateRules $open): array
    {
        $place = $open->place;
        $rules = $this->lateRules->around($place->orgUnitId ?? $open->course?->orgUnitId, $open->course?->courseId, $place->assignmentId);
        $own = null;
        $inherited = null;

        foreach ($rules as $policy) {
            if ($policy->only(array_keys($place->columns())) === $place->columns()) {
                $own = $policy;
            } else {
                $inherited ??= $policy;
            }
        }

        return [
            'course' => $open->course instanceof CourseAccessData ? $this->header->of($open->course) : null,
            'scope' => $place->scope,
            'name' => $open->name,
            'own' => $own instanceof LatePenaltyPolicy ? $this->lateRules->describe($own) : null,
            // What applies here without rules of its own.
            'inherited' => $inherited instanceof LatePenaltyPolicy ? $this->lateRules->describe($inherited) : null,
            'action' => route('late-rules.update', [$place->scope->value, $place->id()], false),
            'backUrl' => match ($place->scope) {
                LateRulesScope::Assignment => route('assignments.edit', $place->id(), false),
                LateRulesScope::Course => route('assignments.index', $place->id(), false),
                default => route('late-rules.index', [], false),
            },
        ];
    }

    /**
     * @return list<LateRulesPlaceData>
     */
    public function places(Reach $reach): array
    {
        $units = $this->orgUnits->options($reach);
        $ids = array_map(fn (OrgUnitSummaryData $unit): int => $unit->id, $units);
        $withRules = LatePenaltyPolicy::query()->whereIntegerInRaw('org_unit_id', $ids)->pluck('org_unit_id')->all();
        $places = $reach->everywhere
            ? [new LateRulesPlaceData(null, 0, LatePenaltyPolicy::query()->ofUniversity()->exists(), route('late-rules.edit', ['university', 0], false))]
            : [];

        foreach ($units as $unit) {
            // The university's own unit is the entry above.
            if ($unit->parentId !== null) {
                $places[] = new LateRulesPlaceData($unit->name, $unit->depth, in_array($unit->id, $withRules, true), route('late-rules.edit', ['unit', $unit->id], false));
            }
        }

        return $places;
    }

    private function university(LateRulesPlace $place): OpenLateRules
    {
        $this->user->authorize(Ability::EditCourseSettings);

        return new OpenLateRules($place, __('assignments.late.university'));
    }

    private function unit(LateRulesPlace $place, int $id): OpenLateRules
    {
        $unit = $this->orgUnits->findMany([$id])[$id] ?? throw new NotFoundHttpException;
        $this->user->authorize(Ability::EditCourseSettings, $id);

        return new OpenLateRules($place, $unit->name);
    }

    private function course(LateRulesPlace $place, int $id): OpenLateRules
    {
        $course = $this->access->course($id, $this->user->id()) ?? throw new NotFoundHttpException;
        $course->authorize(Ability::EditCourseSettings);

        return new OpenLateRules($place, $course->title, $course);
    }

    private function assignment(LateRulesPlace $place, int $id): OpenLateRules
    {
        $open = $this->assignments->openFor(Ability::EditCourseContent, $id);

        return new OpenLateRules($place, $open->item->title, $open->course);
    }
}
