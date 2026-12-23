<?php

declare(strict_types=1);

namespace Modules\Assignments\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Assignments\Models\AssignmentSubmissionFile;

/**
 * @extends Builder<AssignmentSubmissionFile>
 */
final class AssignmentSubmissionFileQuery extends Builder
{
    /**
     * @param  list<int>|Builder<covariant Model>  $ids  values of submission_id, or a query for them
     * @return list<string> in the order they are shown
     */
    public function fileIdsOf(array|Builder $ids): array
    {
        $files = $this->whereIn('submission_id', $ids)->orderBy('position')->get(['file_id']);

        return array_values(array_map(fn (AssignmentSubmissionFile $file): string => $file->file_id, $files->all()));
    }
}
