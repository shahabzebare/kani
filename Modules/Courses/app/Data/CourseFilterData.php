<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Modules\Courses\Enums\CourseListStatus;
use Spatie\LaravelData\Data;

final class CourseFilterData extends Data
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?int $unit = null,
        public readonly ?int $term = null,
        public readonly CourseListStatus $status = CourseListStatus::Current,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:100']];
    }
}
