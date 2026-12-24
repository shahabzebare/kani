<?php

declare(strict_types=1);

namespace Modules\Questions\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Questions\Queries\ImportFileQuery;

/**
 * An image that was found in a file and isn't in the bank yet.
 *
 * @property-read int $batch_id
 * @property-read string $file_id
 * @property-read ImportBatch $batch
 *
 * @method static ImportFileQuery query()
 */
#[Table('question_import_files')]
#[UseEloquentBuilder(ImportFileQuery::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class ImportFile extends Model
{
    /**
     * @return BelongsTo<ImportBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'batch_id');
    }
}
