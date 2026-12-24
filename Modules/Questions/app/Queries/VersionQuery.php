<?php

declare(strict_types=1);

namespace Modules\Questions\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Questions\Models\Version;

/**
 * @extends Builder<Version>
 */
final class VersionQuery extends Builder
{
    /**
     * @param  list<int>  $questionIds
     */
    public function ofQuestions(array $questionIds): self
    {
        return $this->whereIn('question_id', $questionIds);
    }

    /**
     * @return list<int>
     */
    public function ids(): array
    {
        return array_values(array_map(fn (Version $version): int => $version->id, $this->get(['id'])->all()));
    }
}
