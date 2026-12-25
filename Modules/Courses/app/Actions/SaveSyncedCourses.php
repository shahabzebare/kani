<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Core\Data\SyncChange;
use Modules\Core\Data\SyncProblem;
use Modules\Core\Data\SyncResult;
use Modules\Core\Enums\SyncAction;
use Modules\Core\Enums\SyncProblemCode;
use Modules\Courses\Data\SyncedCourse;
use Modules\Courses\Models\AcademicTerm;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseSection;
use Modules\Courses\Services\CampusDates;
use Modules\Courses\Services\CourseSearchText;
use Modules\Courses\Services\CourseStructure;
use Modules\Users\Contracts\SyncsOrgUnits;

/**
 * Creates and updates courses from the student system. What teachers made in them is never touched.
 */
final readonly class SaveSyncedCourses
{
    public function __construct(
        private SyncsOrgUnits $units,
        private CampusDates $dates,
        private CourseStructure $structure,
        private CourseSearchText $searchText,
    ) {}

    /**
     * @param  list<SyncedCourse>  $courses
     */
    public function handle(array $courses, bool $updatesTitles): SyncResult
    {
        return DB::transaction(function () use ($courses, $updatesTitles): SyncResult {
            $changes = [];
            $problems = [];
            $codes = array_map(fn (SyncedCourse $course): string => $course->code, $courses);
            $units = $this->units->ids(array_map(fn (SyncedCourse $course): string => $course->unitCode, $courses));
            $terms = AcademicTerm::query()->whereIn('sis_code', array_unique(array_map(fn (SyncedCourse $course): string => $course->termCode, $courses)))->get()->keyBy('sis_code');
            $existing = Course::query()->whereIn('sis_code', $codes)->orWhereIn('code', $codes)->orderBy('id')->lockForUpdate()->get();
            $linked = $existing->whereNotNull('sis_code')->keyBy('sis_code');
            // The database ignores the case of a course's own code.
            $byCode = $existing->keyBy(fn (Course $course): string => mb_strtolower($course->code));

            foreach ($courses as $course) {
                $term = $terms->get($course->termCode);
                $unitId = $units[$course->unitCode] ?? null;
                $title = mb_substr(mb_trim($course->title), 0, 255);
                $problem = match (true) {
                    $course->code === '', $title === '' => $this->problem(SyncProblemCode::RecordInvalid, $course, details: ['field' => 'title']),
                    ! $term instanceof AcademicTerm => $this->problem(SyncProblemCode::TermMissing, $course, details: ['term' => $course->termCode]),
                    // A course in the wrong department would be open to the wrong staff.
                    $unitId === null => $this->problem(SyncProblemCode::UnitUnknown, $course, details: ['unit' => $course->unitCode]),
                    default => null,
                };

                if ($problem instanceof SyncProblem) {
                    $problems[] = $problem;

                    continue;
                }

                $known = $linked->get($course->code);
                $sameCode = $byCode->get(mb_strtolower($course->code));

                if (! $known instanceof Course && $sameCode instanceof Course) {
                    $isOurs = $sameCode->sis_code === null && $sameCode->deleted_at === null && in_array($sameCode->term_id, [null, $term->id], true);

                    if (! $isOurs) {
                        $problems[] = $this->problem(SyncProblemCode::CourseCodeTaken, $course, $sameCode->id);

                        continue;
                    }

                    $known = $sameCode;
                }

                $altTitle = mb_trim($course->altTitle ?? '');
                $attributes = ['org_unit_id' => $unitId, 'term_id' => $term->id, 'title' => $title, ...$altTitle === '' ? [] : ['alt_title' => $altTitle]];

                if (! $known instanceof Course) {
                    $new = $this->create($course, $attributes, $term);
                    $byCode->put(mb_strtolower($course->code), $new);
                    $changes[] = new SyncChange(SyncAction::Created, $new->id, $course->code);
                } elseif ($known->deleted_at !== null) {
                    $problems[] = $this->problem(SyncProblemCode::CourseDeleted, $course, $known->id);
                } elseif ($known->archived_at === null) {
                    $change = $this->update($known, $course, $updatesTitles ? $attributes : array_diff_key($attributes, ['title' => 1, 'alt_title' => 1]));
                    $changes = [...$changes, ...array_filter([$change])];
                }
            }

            return new SyncResult($changes, $problems);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function create(SyncedCourse $course, array $attributes, AcademicTerm $term): Course
    {
        $new = new Course([...$attributes, 'code' => $course->code]);
        $new->fill([
            'search_text' => $this->searchText->from($new->code, $new->title, $new->alt_title),
            'sis_code' => $course->code,
            'sis_synced_at' => now(),
            'starts_at' => $this->dates->startOf($term->starts_on->toDateString()),
            'ends_at' => $this->dates->endOf($term->ends_on->toDateString()),
            'is_visible' => false,
        ])->save();

        CourseSection::query()->insert(array_map(
            fn (int $position): array => ['course_id' => $new->id, 'position' => $position],
            range(0, config()->integer('courses.sections_in_term')),
        ));

        return $new;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function update(Course $known, SyncedCourse $course, array $attributes): ?SyncChange
    {
        $action = $known->sis_code === null ? SyncAction::Adopted : SyncAction::Updated;
        $known->fill([...$attributes, 'sis_code' => $course->code]);
        $after = $known->getDirty();

        if ($after === []) {
            return null;
        }

        $before = array_map(fn (string $column): mixed => $known->getRawOriginal($column), array_combine(array_keys($after), array_keys($after)));

        $this->structure->change($known->id, fn (): bool => $known->fill([
            'sis_synced_at' => now(),
            'search_text' => $this->searchText->from($known->code, $known->title, $known->alt_title),
        ])->save());

        return new SyncChange($action, $known->id, $course->code, $before, $after);
    }

    /**
     * @param  array<string, string>  $details
     */
    private function problem(SyncProblemCode $code, SyncedCourse $course, ?int $courseId = null, array $details = []): SyncProblem
    {
        return new SyncProblem($code, $course->code, $courseId, $courseId, [...$details, 'name' => $course->title]);
    }
}
