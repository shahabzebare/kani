<?php

declare(strict_types=1);

namespace Modules\Reports\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\CourseHeaderData;
use Modules\Reports\Data\ReportLinkData;
use Modules\Reports\Enums\ReportKind;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * The reports about one course that a person may open.
 */
final readonly class CourseReports
{
    public function __construct(
        private CurrentUser $user,
        private CourseAccess $courses,
        private CourseHeader $header,
    ) {}

    /**
     * Answers with 404 when the signed-in person may not know about the course, and 403 without the report.
     */
    public function open(int $courseId, ReportKind $kind): CourseAccessData
    {
        $course = $this->course($courseId);
        throw_unless($this->allows($course, $kind), AuthorizationException::class);

        return $course;
    }

    public function openToExport(int $courseId, ReportKind $kind): CourseAccessData
    {
        $course = $this->open($courseId, $kind);
        $course->authorize($kind->exportNeeds());

        return $course;
    }

    public function course(int $courseId): CourseAccessData
    {
        return $this->courses->course($courseId, $this->user->id()) ?? abort(404);
    }

    /**
     * @return list<ReportLinkData>
     */
    public function links(CourseAccessData $course): array
    {
        $links = [];

        foreach (ReportKind::cases() as $kind) {
            if ($this->allows($course, $kind)) {
                $links[] = new ReportLinkData($kind, route("courses.reports.{$kind->value}", $course->courseId, false));
            }
        }

        return $links;
    }

    /**
     * What every report page of a course gets.
     *
     * @return array{course: CourseHeaderData, reports: list<ReportLinkData>, canExport: bool}
     */
    public function frame(CourseAccessData $course, ReportKind $kind): array
    {
        return [
            'course' => $this->header->of($course),
            'reports' => $this->links($course),
            'canExport' => $course->can($kind->exportNeeds()),
        ];
    }

    private function allows(CourseAccessData $course, ReportKind $kind): bool
    {
        return array_all($kind->needs(), fn (Ability $ability): bool => $course->can($ability));
    }
}
