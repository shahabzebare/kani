<?php

declare(strict_types=1);

namespace Modules\Quizzes\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Modules\Quizzes\Queries\QuizExtensionQuery;

/**
 * Another time, or more minutes, for one student or for one group. ExtendedTimes decides what counts.
 *
 * @property-read int $id
 * @property-read int $quiz_id
 * @property-read int $course_id
 * @property-read int|null $student_id
 * @property-read int|null $group_id
 * @property-read CarbonImmutable|null $opens_at
 * @property-read CarbonImmutable|null $closes_at
 * @property-read int|null $extra_minutes
 * @property-read string $reason
 * @property-read int|null $updated_by
 * @property-read CarbonImmutable $updated_at
 *
 * @method static QuizExtensionQuery query()
 */
#[UseEloquentBuilder(QuizExtensionQuery::class)]
final class QuizExtension extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['opens_at' => 'immutable_datetime', 'closes_at' => 'immutable_datetime'];
    }
}
