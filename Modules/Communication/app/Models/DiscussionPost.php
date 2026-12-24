<?php

declare(strict_types=1);

namespace Modules\Communication\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Communication\Database\Factories\DiscussionPostFactory;
use Modules\Communication\Queries\DiscussionPostQuery;

/**
 * @property-read int $id
 * @property-read int $thread_id
 * @property-read int|null $parent_id null for the text that opened the topic
 * @property-read int $author_id
 * @property-read string $body_html cleaned HTML
 * @property-read string $body_text
 * @property-read CarbonImmutable $notify_at
 * @property-read CarbonImmutable|null $notified_at
 * @property-read CarbonImmutable|null $edited_at
 * @property-read CarbonImmutable|null $removed_at
 * @property-read CarbonImmutable $created_at
 * @property-read DiscussionPost|null $parent
 * @property-read DiscussionThread $thread
 *
 * @method static DiscussionPostQuery query()
 */
#[UseEloquentBuilder(DiscussionPostQuery::class)]
#[UseFactory(DiscussionPostFactory::class)]
final class DiscussionPost extends Model
{
    /** @use HasFactory<DiscussionPostFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<DiscussionPost, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return BelongsTo<DiscussionThread, $this>
     */
    public function thread(): BelongsTo
    {
        return $this->belongsTo(DiscussionThread::class, 'thread_id');
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'notify_at' => 'immutable_datetime',
            'notified_at' => 'immutable_datetime',
            'edited_at' => 'immutable_datetime',
            'removed_at' => 'immutable_datetime',
        ];
    }
}
