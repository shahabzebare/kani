<?php

declare(strict_types=1);

namespace Modules\Notifications\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Notifications\Enums\Priority;
use Modules\Notifications\Queries\NotificationQuery;

/**
 * One line in one person's list. Its texts are written when somebody reads it, in their language of that moment.
 *
 * @property-read int $id
 * @property-read int $user_id
 * @property-read int|null $course_id
 * @property-read int|null $content_item_id
 * @property-read int|null $subject_id
 * @property-read CarbonImmutable $created_at
 * @property-read CarbonImmutable|null $read_at
 * @property-read bool $muted
 * @property-read Priority $priority
 * @property-read string $type_key
 * @property-read string $link_route
 * @property-read array<string, string|int> $link_params
 * @property-read array<string, string|int|array{at: string}> $params
 *
 * @method static NotificationQuery query()
 */
#[UseEloquentBuilder(NotificationQuery::class)]
#[WithoutTimestamps]
final class Notification extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'read_at' => 'immutable_datetime',
            'priority' => Priority::class,
            'link_params' => 'array',
            'params' => 'array',
        ];
    }
}
