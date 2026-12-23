<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\CourseSection;

final readonly class PurgeSection
{
    public function __construct(private PurgeItems $purgeItems) {}

    public function handle(CourseSection $section): void
    {
        DB::transaction(function () use ($section): void {
            $this->purgeItems->handle(array_values(ContentItem::query()->where('section_id', $section->id)->get()->all()));
            $section->delete();
        });
    }
}
