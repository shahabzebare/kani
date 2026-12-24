<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Modules\Grades\Data\ReleaseFormData;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;

/**
 * Releases and locks what a teacher planned for this minute. One failure doesn't stop the others.
 */
final readonly class ApplyDueChanges
{
    public function __construct(
        private SetRelease $setRelease,
        private SetLock $setLock,
    ) {}

    public function handle(): void
    {
        $release = new ReleaseFormData(ReleaseState::Released);

        // A category takes its columns along, so columns are read after it.
        foreach (GradeCategory::query()->whereNull('deleted_at')->due()->get() as $category) {
            rescue(fn () => $this->setRelease->handle($category, $release, null));
        }

        foreach (GradeItem::query()->notDeleted()->due()->get() as $item) {
            rescue(fn () => $this->setRelease->handle($item, $release, null));
        }

        foreach (GradeItem::query()->notDeleted()->dueToLock()->get() as $item) {
            rescue(fn () => $this->setLock->handle($item, true, null, null));
        }
    }
}
