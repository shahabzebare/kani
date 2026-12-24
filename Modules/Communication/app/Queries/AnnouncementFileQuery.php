<?php

declare(strict_types=1);

namespace Modules\Communication\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Communication\Models\AnnouncementFile;

/**
 * @extends Builder<AnnouncementFile>
 */
final class AnnouncementFileQuery extends Builder
{
    /**
     * @param  list<int>  $announcementIds
     * @return array<int, list<string>> file ids in the order they are shown, keyed by announcement, with an entry for every id
     */
    public function fileIdsOf(array $announcementIds): array
    {
        $found = array_fill_keys($announcementIds, []);

        foreach ($this->whereIntegerInRaw('announcement_id', $announcementIds)->orderBy('position')->get() as $file) {
            $found[$file->announcement_id][] = $file->file_id;
        }

        return $found;
    }
}
