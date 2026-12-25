<?php

declare(strict_types=1);

namespace Modules\Dashboard\Data;

use Modules\Courses\Data\DeadlineData;
use Modules\Courses\Data\OwnCourseData;
use Modules\Courses\Enums\DeadlineStatus;
use Spatie\LaravelData\Data;

/**
 * A deadline with the course it belongs to.
 */
final class AgendaRowData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly string $courseCode,
        public readonly string $title,
        public readonly string $url,
        public readonly string $at,
        public readonly string $moment,
        public readonly ?string $lateUntil,
        /** Null when the reader teaches the course. */
        public readonly ?DeadlineStatus $status,
        public readonly ?int $submitted,
        public readonly ?int $students,
        public readonly bool $isVisible,
        /** The reader has more time than the class. */
        public readonly bool $isExtended,
    ) {}

    public static function of(DeadlineData $deadline, OwnCourseData $course): self
    {
        return new self(
            key: "{$deadline->type}-{$deadline->id}",
            courseCode: $course->code,
            title: $deadline->title,
            url: $deadline->url,
            at: $deadline->at->toIso8601String(),
            moment: $deadline->moment->value,
            lateUntil: $deadline->lateUntil?->toIso8601String(),
            status: $deadline->status,
            submitted: $deadline->submitted,
            students: $deadline->students,
            isVisible: $deadline->isVisible,
            isExtended: $deadline->isExtended,
        );
    }
}
