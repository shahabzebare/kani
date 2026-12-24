<?php

declare(strict_types=1);

namespace Modules\Questions\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Questions\Models\VersionFile;

/**
 * @extends Builder<VersionFile>
 */
final class VersionFileQuery extends Builder
{
    /**
     * @param  list<int>  $versionIds
     */
    public function ofVersions(array $versionIds): self
    {
        return $this->whereIn('question_version_id', $versionIds);
    }

    /**
     * @return list<string>
     */
    public function fileIds(): array
    {
        return array_values(array_unique(array_map(fn (VersionFile $link): string => $link->file_id, $this->get(['file_id'])->all())));
    }
}
