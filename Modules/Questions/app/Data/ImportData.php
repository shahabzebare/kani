<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Carbon\CarbonImmutable;
use Modules\Questions\Enums\ImportFailure;
use Modules\Questions\Enums\ImportFormat;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Models\ImportBatch;
use Spatie\LaravelData\Data;

final class ImportData extends Data
{
    /**
     * @param  list<array{encoding: string, lines: list<string>}>  $samples  the start of the file in each likely encoding, when a teacher has to choose
     * @param  array<string, int>  $counts  by ImportItemStatus, and "undone" and "kept"
     */
    public function __construct(
        public readonly int $id,
        public readonly string $fileName,
        public readonly ?ImportFormat $format,
        public readonly ImportStatus $status,
        public readonly array $samples,
        public readonly array $counts,
        public readonly ?ImportFailure $failure,
        public readonly ?string $failureDetail,
        public readonly CarbonImmutable $createdAt,
        public readonly CarbonImmutable $expiresAt,
    ) {}

    public static function of(ImportBatch $batch): self
    {
        return new self(
            $batch->id,
            $batch->file_name,
            $batch->format,
            $batch->status,
            $batch->samples ?? [],
            $batch->counts,
            $batch->failure_code,
            $batch->failure_detail,
            $batch->created_at,
            $batch->expires_at,
        );
    }
}
