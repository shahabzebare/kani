<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

final class NewCourseData extends Data
{
    /**
     * @param  list<int>  $teacherIds
     */
    public function __construct(
        public readonly CourseSettingsData $settings,
        /** Besides the general section. Null uses the site's usual number. */
        public readonly ?int $sectionCount = null,
        public readonly array $teacherIds = [],
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'sectionCount' => ['nullable', 'integer', 'between:0,52'],
            'teacherIds' => ['array', 'max:20'],
            'teacherIds.*' => ['integer'],
        ];
    }
}
