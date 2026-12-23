<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Database\Eloquent\Collection;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\CourseSection;

/**
 * Deletes for good what has been in a recycle bin for longer than the site keeps it.
 */
final readonly class EmptyOldBins
{
    private const int AT_ONCE = 200;

    public function __construct(
        private PurgeItems $purgeItems,
        private PurgeSection $purgeSection,
    ) {}

    public function handle(): void
    {
        $limit = now()->subDays(config()->integer('courses.bin_days'));

        CourseSection::query()->where('deleted_at', '<', $limit)->chunkById(self::AT_ONCE, function (Collection $sections): void {
            $sections->each(fn (CourseSection $section) => $this->purgeSection->handle($section));
        });

        ContentItem::query()->where('deleted_at', '<', $limit)->chunkById(self::AT_ONCE, function (Collection $items): void {
            $this->purgeItems->handle(array_values($items->all()));
        });
    }
}
