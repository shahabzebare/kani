<?php

declare(strict_types=1);

namespace Modules\Communication\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Communication\Models\DiscussionPostFile;

/**
 * @extends Builder<DiscussionPostFile>
 */
final class DiscussionPostFileQuery extends Builder
{
    /**
     * @param  list<int>  $postIds
     * @return array<int, list<string>> file ids in the order they are shown, keyed by post, with an entry for every id
     */
    public function fileIdsOf(array $postIds): array
    {
        $found = array_fill_keys($postIds, []);

        foreach ($this->whereIntegerInRaw('post_id', $postIds)->orderBy('position')->get() as $file) {
            $found[$file->post_id][] = $file->file_id;
        }

        return $found;
    }
}
