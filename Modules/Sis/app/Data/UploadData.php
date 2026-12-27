<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Carbon\CarbonImmutable;
use Modules\Sis\Enums\UploadFailure;
use Modules\Sis\Enums\UploadStatus;
use Modules\Sis\Models\Upload;
use Spatie\LaravelData\Data;

final class UploadData extends Data
{
    /**
     * @param  list<array{encoding: string, lines: list<string>}>  $samples  the start of the file in each likely encoding, when a person has to choose
     */
    public function __construct(
        public readonly int $id,
        public readonly string $fileName,
        public readonly ?string $uploadedBy,
        public readonly UploadStatus $status,
        public readonly array $samples,
        public readonly ?UploadFailure $failure,
        public readonly ?string $failureDetail,
        public readonly CarbonImmutable $createdAt,
        public readonly CarbonImmutable $expiresAt,
    ) {}

    public static function of(Upload $upload, ?string $uploadedBy): self
    {
        return new self(
            $upload->id,
            $upload->file_name,
            $uploadedBy,
            $upload->status,
            $upload->samples ?? [],
            $upload->failure_code,
            $upload->failure_detail,
            $upload->created_at,
            $upload->expires_at,
        );
    }
}
