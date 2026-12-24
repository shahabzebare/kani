<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Carbon\CarbonImmutable;
use Modules\Assignments\Enums\SubmissionStatus;
use Modules\Files\Data\FileData;
use Spatie\LaravelData\Data;

/**
 * A student's work.
 */
final class SubmissionData extends Data
{
    /**
     * @param  list<FileData>  $files
     */
    public function __construct(
        public readonly SubmissionStatus $status,
        /** Goes back with every save. */
        public readonly int $version,
        public readonly ?string $text,
        public readonly ?int $wordCount,
        public readonly array $files,
        public readonly ?CarbonImmutable $submittedAt,
        public readonly int $lateBySeconds,
        /** Null until the work is handed in. */
        public readonly ?string $receiptCode,
        public readonly CarbonImmutable $savedAt,
    ) {}
}
