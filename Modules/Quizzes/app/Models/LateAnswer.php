<?php

declare(strict_types=1);

namespace Modules\Quizzes\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Quizzes\Enums\LateDecision;
use Modules\Quizzes\Queries\LateAnswerQuery;

/**
 * An answer that arrived after the deadline. It counts only if a teacher accepts it.
 *
 * @property-read int $id
 * @property-read int $attempt_id
 * @property-read int $position
 * @property-read CarbonImmutable $received_at
 * @property-read array<string, mixed> $response
 * @property-read LateDecision $decision
 *
 * @method static LateAnswerQuery query()
 */
#[Table('quiz_late_responses')]
#[UseEloquentBuilder(LateAnswerQuery::class)]
#[WithoutTimestamps]
final class LateAnswer extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'received_at' => 'immutable_datetime',
            'response' => 'array',
            'decision' => LateDecision::class,
        ];
    }
}
