<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Communication\Data\BoardFormData;
use Modules\Communication\Models\DiscussionBoard;
use Modules\Courses\Contracts\CourseContents;

final readonly class SaveBoard
{
    public function __construct(private CourseContents $contents) {}

    /**
     * Changes the discussion of $itemId, or adds a new one to $sectionId.
     *
     * @return int the content item's id
     */
    public function handle(BoardFormData $form, int $userId, int $sectionId, ?int $itemId = null): int
    {
        return DB::transaction(function () use ($form, $userId, $sectionId, $itemId): int {
            $id = $itemId ?? $this->contents->add($sectionId, 'discussion', $form->details, $userId);

            if ($itemId !== null) {
                $this->contents->update($id, $form->details);
            }

            DiscussionBoard::query()->updateOrCreate(['id' => $id], ['mode' => $form->mode]);

            return $id;
        });
    }
}
