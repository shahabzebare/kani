<?php

declare(strict_types=1);

namespace Modules\Courses\Actions;

use Illuminate\Support\Str;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\ContentItemFile;
use Modules\Courses\Services\ActivityTypes;
use Modules\Courses\Services\CourseStructure;
use Modules\Files\Contracts\FileLibrary;

/**
 * Puts a hidden copy right below the original.
 */
final readonly class DuplicateItem
{
    public function __construct(
        private CourseStructure $structure,
        private ActivityTypes $types,
        private FileLibrary $files,
    ) {}

    public function handle(ContentItem $item, int $userId): int
    {
        return $this->structure->change($item->course_id, function () use ($item, $userId): int {
            $links = ContentItemFile::query()->ofItems([$item->id])->get();
            $newIds = $this->files->duplicate(array_values(array_map(fn (ContentItemFile $link): string => $link->file_id, $links->all())), $userId);

            $copy = ContentItem::query()->create([
                'course_id' => $item->course_id,
                'section_id' => $item->section_id,
                'type' => $item->type,
                'title' => Str::limit($item->title, 240, '').' '.__('courses.copy_suffix'),
                'description' => $item->description === null ? null : strtr($item->description, $newIds),
                'show_description' => $item->show_description,
                'is_visible' => false,
                'created_by' => $userId,
            ]);

            ContentItemFile::query()->insert(array_values(array_map(fn (ContentItemFile $link): array => [
                'file_id' => $newIds[$link->file_id],
                'content_item_id' => $copy->id,
                'purpose' => $link->purpose->value,
                'position' => $link->position,
            ], $links->all())));

            $this->types->get($item->type)->duplicate($item->id, $copy->id, $newIds);

            $order = [];

            foreach (ContentItem::query()->notDeleted()->whereKeyNot($copy->id)->idsInSection($item->section_id) as $id) {
                $order[] = $id;

                if ($id === $item->id) {
                    $order[] = $copy->id;
                }
            }

            ContentItem::query()->placeInOrder($item->section_id, $order);

            return $copy->id;
        });
    }
}
