<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;

/**
 * What has to change so that students see a column or category, or stop seeing it.
 */
final readonly class ReleasePlan
{
    /**
     * A category takes everything inside it along. To show one column, the categories around it must open too, and
     * whatever they kept out of sight is hidden first. Otherwise releasing the midterm could show the final exam.
     *
     * @return array{change: list<GradeCategory|GradeItem>, open: list<GradeCategory>, hide: list<GradeCategory|GradeItem>}
     */
    public function of(GradebookOutline $outline, GradeCategory|GradeItem $part, ReleaseState $state): array
    {
        $change = [$part, ...($part instanceof GradeCategory ? $this->inside($outline, $part) : [])];
        $open = [];
        $hide = [];

        if ($state === ReleaseState::Released) {
            foreach ($this->around($outline, $part) as $category) {
                if ($category->release_state !== ReleaseState::Released) {
                    $open[] = $category;
                }
            }
        }

        if ($open !== []) {
            $stays = [...$change, ...$open];
            // The last one found is the outermost.
            $hide = array_filter($this->inside($outline, $open[count($open) - 1]), fn (GradeCategory|GradeItem $other): bool => $other->release_state === ReleaseState::Released
                && ! in_array($other, $stays, true));
        }

        return ['change' => $change, 'open' => $open, 'hide' => array_values($hide)];
    }

    /**
     * @return list<GradeCategory|GradeItem>
     */
    private function inside(GradebookOutline $outline, GradeCategory $category): array
    {
        $parts = [];

        foreach ($outline->children[$category->id] ?? [] as $child) {
            $parts = [...$parts, $child, ...($child instanceof GradeCategory ? $this->inside($outline, $child) : [])];
        }

        return $parts;
    }

    /**
     * @return list<GradeCategory> from the inside out
     */
    private function around(GradebookOutline $outline, GradeCategory|GradeItem $part): array
    {
        $around = [];
        $id = $part instanceof GradeItem ? $part->category_id : $part->parent_id;

        while ($id !== null) {
            $around[] = $outline->categories[$id];
            $id = $outline->categories[$id]->parent_id;
        }

        return $around;
    }
}
