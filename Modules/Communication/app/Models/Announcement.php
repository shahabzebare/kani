<?php

declare(strict_types=1);

namespace Modules\Communication\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Communication\Database\Factories\AnnouncementFactory;
use Modules\Communication\Enums\AnnouncementScope;
use Modules\Communication\Enums\AnnouncementStatus;
use Modules\Communication\Enums\Audience;
use Modules\Communication\Queries\AnnouncementQuery;

/**
 * @property-read int $id
 * @property-read AnnouncementScope $scope
 * @property-read int|null $course_id
 * @property-read int|null $org_unit_id
 * @property-read int $author_id
 * @property-read Audience $audience
 * @property-read int|null $group_id for Audience::Group. Null when the group was deleted
 * @property-read string $title
 * @property-read string $body_html cleaned HTML
 * @property-read string $body_text
 * @property-read AnnouncementStatus $status
 * @property-read bool $is_urgent
 * @property-read CarbonImmutable|null $publish_at
 * @property-read CarbonImmutable|null $published_at
 * @property-read CarbonImmutable|null $notify_at
 * @property-read CarbonImmutable|null $notified_at
 * @property-read CarbonImmutable|null $pinned_until
 * @property-read CarbonImmutable|null $edited_at
 * @property-read bool|null $is_read see AnnouncementQuery::withReadBy()
 *
 * @method static AnnouncementQuery query()
 */
#[UseEloquentBuilder(AnnouncementQuery::class)]
#[UseFactory(AnnouncementFactory::class)]
final class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory;

    public function isPublished(): bool
    {
        return $this->status === AnnouncementStatus::Published;
    }

    public function isPinned(): bool
    {
        return $this->pinned_until?->isFuture() === true;
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'scope' => AnnouncementScope::class,
            'audience' => Audience::class,
            'status' => AnnouncementStatus::class,
            'publish_at' => 'immutable_datetime',
            'published_at' => 'immutable_datetime',
            'notify_at' => 'immutable_datetime',
            'notified_at' => 'immutable_datetime',
            'pinned_until' => 'immutable_datetime',
            'edited_at' => 'immutable_datetime',
        ];
    }
}
