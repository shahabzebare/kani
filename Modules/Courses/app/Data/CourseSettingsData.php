<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Illuminate\Validation\Rule;
use Modules\Courses\Enums\HiddenSections;
use Spatie\LaravelData\Attributes\Validation\AfterOrEqual;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Validation\References\FieldReference;

/**
 * The settings form of a course.
 */
final class CourseSettingsData extends Data
{
    public function __construct(
        public readonly string $title,
        public readonly ?string $altTitle,
        public readonly string $code,
        public readonly int $orgUnitId,
        public readonly ?int $termId,
        public readonly ?string $summary,
        public readonly string $startsOn,
        public readonly ?string $endsOn,
        public readonly bool $isVisible,
        public readonly bool $showWeekDates,
        public readonly HiddenSections $hiddenSections,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        $course = request()->route('course');

        return [
            'title' => ['required', 'string', 'max:255'],
            'altTitle' => ['nullable', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('courses', 'code')->ignore($course)],
            'orgUnitId' => ['required', 'integer', 'exists:org_units,id'],
            'termId' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'summary' => ['nullable', 'string', 'max:50000'],
            'startsOn' => ['required', 'date_format:Y-m-d'],
            'endsOn' => ['nullable', 'date_format:Y-m-d', new AfterOrEqual(new FieldReference('startsOn'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return ['code.unique' => __('courses.code_taken')];
    }
}
