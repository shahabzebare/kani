<?php

declare(strict_types=1);

namespace Modules\Quizzes\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Quizzes\Queries\AttemptEventQuery;

/**
 * What happened to an attempt, for when somebody disputes an exam. Rows can't be changed.
 *
 * @property-read int $id
 * @property-read CarbonImmutable $occurred_at
 * @property-read int $attempt_id
 * @property-read int|null $actor_id
 * @property-read string $kind
 * @property-read string|null $ip
 *
 * @method static AttemptEventQuery query()
 */
#[Table('quiz_attempt_events')]
#[UseEloquentBuilder(AttemptEventQuery::class)]
#[WithoutTimestamps]
final class AttemptEvent extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'occurred_at' => 'immutable_datetime',
            'payload' => 'array',
        ];
    }
}
