<?php

declare(strict_types=1);

namespace Modules\Communication\Data;

use Carbon\CarbonImmutable;
use Modules\Communication\Enums\AnnouncementStatus;
use Modules\Communication\Enums\Audience;
use Modules\Users\Data\UserSummaryData;
use Spatie\LaravelData\Data;

/**
 * An announcement as a list shows it.
 */
final class AnnouncementData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $excerpt,
        /** The course's code, or the name of the unit or the university. Null inside a course, where it is known. */
        public readonly ?string $place,
        public readonly ?UserSummaryData $author,
        public readonly Audience $audience,
        /** For Audience::Group. Null when the group was deleted. */
        public readonly ?string $group,
        public readonly AnnouncementStatus $status,
        public readonly bool $isUrgent,
        public readonly bool $isPinned,
        public readonly bool $isRead,
        /** When it was published, or will be. Null for a draft. */
        public readonly ?CarbonImmutable $publishedAt,
        public readonly ?CarbonImmutable $editedAt,
        public readonly string $url,
    ) {}
}
