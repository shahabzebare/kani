<?php

declare(strict_types=1);

namespace Modules\Communication\Data;

use Carbon\CarbonImmutable;
use Modules\Files\Data\FileData;
use Modules\Users\Data\UserSummaryData;
use Spatie\LaravelData\Data;

final class PostData extends Data
{
    /**
     * @param  list<FileData>  $files
     */
    public function __construct(
        public readonly int $id,
        public readonly ?UserSummaryData $author,
        public readonly bool $isTeacher,
        /** Null when a teacher removed the post. Its place stays, because others replied to it. */
        public readonly ?string $body,
        public readonly array $files,
        public readonly CarbonImmutable $createdAt,
        public readonly ?CarbonImmutable $editedAt,
        /** Null for the first post and for a direct reply to it. */
        public readonly ?QuotedPostData $replyTo,
        /** Whether this person sees it for the first time. */
        public readonly bool $isNew,
        public readonly bool $canEdit,
        public readonly bool $canDelete,
    ) {}
}
