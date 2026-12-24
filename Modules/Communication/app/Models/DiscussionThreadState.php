<?php

declare(strict_types=1);

namespace Modules\Communication\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Communication\Enums\Follow;
use Modules\Communication\Queries\DiscussionThreadStateQuery;

/**
 * @property-read int $user_id
 * @property-read int $thread_id
 * @property-read CarbonImmutable|null $last_read_at
 * @property-read Follow|null $follow
 *
 * @method static DiscussionThreadStateQuery query()
 */
#[UseEloquentBuilder(DiscussionThreadStateQuery::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class DiscussionThreadState extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'last_read_at' => 'immutable_datetime',
            'follow' => Follow::class,
        ];
    }
}
