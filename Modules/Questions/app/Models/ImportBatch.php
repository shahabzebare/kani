<?php

declare(strict_types=1);

namespace Modules\Questions\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Questions\Enums\ImportFailure;
use Modules\Questions\Enums\ImportFormat;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Enums\TextEncoding;
use Modules\Questions\Queries\ImportBatchQuery;

/**
 * One file that a teacher brings into a bank.
 *
 * @property-read int $id
 * @property-read int $bank_id
 * @property-read int|null $target_category_id
 * @property-read int|null $uploaded_by
 * @property-read string|null $file_id null once the file is read
 * @property-read string $file_name
 * @property-read ImportFormat|null $format
 * @property-read TextEncoding|null $encoding
 * @property-read list<array{encoding: string, lines: list<string>}>|null $samples
 * @property-read ImportStatus $status
 * @property-read bool $use_categories
 * @property-read array<string, int> $counts by ImportItemStatus, and "undone" and "kept" after it was undone
 * @property-read ImportFailure|null $failure_code
 * @property-read string|null $failure_detail
 * @property-read CarbonImmutable $created_at
 * @property-read CarbonImmutable $expires_at
 * @property-read Bank $bank
 *
 * @method static ImportBatchQuery query()
 */
#[Table('question_import_batches')]
#[UseEloquentBuilder(ImportBatchQuery::class)]
final class ImportBatch extends Model
{
    /**
     * @return BelongsTo<Bank, $this>
     */
    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'format' => ImportFormat::class,
            'encoding' => TextEncoding::class,
            'samples' => 'array',
            'status' => ImportStatus::class,
            'use_categories' => 'boolean',
            'counts' => 'array',
            'failure_code' => ImportFailure::class,
            'expires_at' => 'immutable_datetime',
        ];
    }
}
