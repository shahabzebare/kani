<?php

declare(strict_types=1);

namespace Modules\Files\Actions;

use Illuminate\Support\Str;
use Modules\Files\Models\File;

final readonly class DuplicateFiles
{
    /**
     * @param  list<string>  $ids
     * @return array<string, string> new file id, keyed by the old one
     */
    public function handle(array $ids, int $userId): array
    {
        $copies = [];
        $rows = [];

        foreach (File::query()->whereKey($ids)->whereNotNull('linked_as')->get() as $file) {
            $copies[$file->id] = (string) Str::uuid7();
            $rows[] = [
                'id' => $copies[$file->id],
                'blob_id' => $file->blob_id,
                'uploaded_by' => $userId,
                'linked_as' => $file->linked_as,
                'name' => $file->name,
                'created_at' => now(),
            ];
        }

        File::query()->insert($rows);

        return $copies;
    }
}
