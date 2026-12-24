<?php

declare(strict_types=1);

namespace Modules\Assignments\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Assignments\Models\AssignmentFeedbackFile;

/**
 * @extends Builder<AssignmentFeedbackFile>
 */
final class AssignmentFeedbackFileQuery extends Builder
{
    /**
     * @param  list<int>|Builder<covariant Model>  $ids  values of grade_id, or a query for them
     * @return list<string> in the order they are shown
     */
    public function fileIdsOf(array|Builder $ids): array
    {
        $files = $this->whereIn('grade_id', $ids)->orderBy('position')->get(['file_id']);

        return array_values(array_map(fn (AssignmentFeedbackFile $file): string => $file->file_id, $files->all()));
    }
}
