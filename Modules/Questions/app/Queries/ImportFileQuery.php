<?php

declare(strict_types=1);

namespace Modules\Questions\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Questions\Models\ImportFile;

/**
 * @extends Builder<ImportFile>
 */
final class ImportFileQuery extends Builder
{
    /**
     * @return list<string>
     */
    public function fileIds(): array
    {
        return array_values(array_map(fn (ImportFile $file): string => $file->file_id, $this->get(['file_id'])->all()));
    }
}
