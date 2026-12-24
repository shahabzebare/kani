<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Core\Data\SyncProblem;
use Modules\Core\Data\SyncResult;
use Modules\Core\Enums\SyncProblemCode;
use Modules\Courses\Actions\RemoveSyncedMembers;
use Modules\Courses\Actions\SaveSyncedCourses;
use Modules\Courses\Actions\SaveSyncedMembers;
use Modules\Courses\Actions\SaveSyncedTerms;
use Modules\Courses\Contracts\SyncsCourses;
use Modules\Courses\Models\Course;
use Modules\Courses\Models\CourseMember;

final readonly class StudentSystemCourses implements SyncsCourses
{
    public function __construct(
        private SaveSyncedTerms $saveTerms,
        private SaveSyncedCourses $saveCourses,
        private SaveSyncedMembers $saveMembers,
        private RemoveSyncedMembers $removeMembers,
    ) {}

    public function saveTerms(array $terms): SyncResult
    {
        return $this->saveTerms->handle($terms);
    }

    public function saveCourses(array $courses, bool $updatesTitles): SyncResult
    {
        return $this->saveCourses->handle($courses, $updatesTitles);
    }

    public function missingCourses(string $termCode, array $codes): array
    {
        $listed = array_flip($codes);
        $problems = [];

        foreach (Course::query()->fromStudentSystem($termCode)->get(['id', 'sis_code', 'title']) as $course) {
            if (! isset($listed[(string) $course->sis_code])) {
                $problems[] = new SyncProblem(SyncProblemCode::CourseMissing, (string) $course->sis_code, $course->id, $course->id, ['name' => $course->title]);
            }
        }

        return $problems;
    }

    public function courseIds(string $termCode): array
    {
        $ids = [];

        foreach (Course::query()->fromStudentSystem($termCode)->get(['id', 'sis_code']) as $course) {
            $ids[(string) $course->sis_code] = $course->id;
        }

        return $ids;
    }

    public function memberCounts(string $termCode): array
    {
        $counts = [];

        $courses = CourseMember::query()
            ->active()
            ->fromStudentSystem()
            ->whereIn('course_id', Course::query()->fromStudentSystem($termCode)->select('id'))
            ->selectRaw('course_id, count(*) as people')
            ->groupBy('course_id')
            ->get();

        foreach ($courses as $course) {
            $counts[$course->course_id] = $course->people ?? 0;
        }

        return $counts;
    }

    public function saveMembers(int $courseId, array $members): SyncResult
    {
        return $this->saveMembers->handle($courseId, $members);
    }

    public function removeMembers(array $losses): SyncResult
    {
        return $this->removeMembers->handle($losses);
    }
}
