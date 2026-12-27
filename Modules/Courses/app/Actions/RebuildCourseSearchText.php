<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Courses\Models\Course;
use Modules\Courses\Services\CourseSearchText;

/**
 * Writes courses.search_text of every course again. A migration runs it when the rules of SearchText change.
 */
final readonly class RebuildCourseSearchText
{
    private const int BATCH = 1000;

    public function __construct(private CourseSearchText $searchText) {}

    public function handle(): void
    {
        Course::query()->select(['id', 'code', 'title', 'alt_title'])->chunkById(self::BATCH, function (Collection $courses): void {
            $texts = $courses->map(fn (Course $course): array => [
                'id' => $course->id,
                'folded' => $this->searchText->from($course->code, $course->title, $course->alt_title),
            ]);

            DB::update(<<<'SQL'
                update courses set search_text = fresh.folded
                from json_to_recordset(?) as fresh (id bigint, folded text)
                where courses.id = fresh.id and courses.search_text <> fresh.folded
                SQL, [$texts->toJson()]);
        });
    }
}
