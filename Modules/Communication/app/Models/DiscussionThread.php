<?php

declare(strict_types=1);

namespace Modules\Communication\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Communication\Database\Factories\DiscussionThreadFactory;
use Modules\Communication\Queries\DiscussionThreadQuery;

/**
 * @property-read int $id
 * @property-read int $board_id
 * @property-read int $author_id
 * @property-read string $title
 * @property-read int $reply_count
 * @property-read CarbonImmutable $last_post_at
 * @property-read int|null $last_post_user_id
 * @property-read CarbonImmutable|null $pinned_at
 * @property-read CarbonImmutable|null $locked_at
 * @property-read CarbonImmutable|null $deleted_at
 * @property-read CarbonImmutable $created_at
 *
 * @method static DiscussionThreadQuery query()
 */
#[UseEloquentBuilder(DiscussionThreadQuery::class)]
#[UseFactory(DiscussionThreadFactory::class)]
final class DiscussionThread extends Model
{
    /** @use HasFactory<DiscussionThreadFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'last_post_at' => 'immutable_datetime',
            'pinned_at' => 'immutable_datetime',
            'locked_at' => 'immutable_datetime',
            'deleted_at' => 'immutable_datetime',
        ];
    }
}
