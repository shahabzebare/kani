<?php

declare(strict_types=1);

namespace Modules\Files\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Files\Models\File;
use Modules\Files\Models\FileBlob;

/**
 * @extends Builder<FileBlob>
 */
final class FileBlobQuery extends Builder
{
    public function whereSha256(string $sha256): self
    {
        return $this->where('sha256', '\x'.$sha256);
    }

    /**
     * Contents that no file uses any more.
     */
    public function unused(): self
    {
        return $this->whereNotExists(File::query()->select('id')->whereColumn('files.blob_id', 'file_blobs.id')->toBase());
    }
}
