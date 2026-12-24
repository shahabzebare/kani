<?php

declare(strict_types=1);

namespace Modules\Quizzes\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Quizzes\Enums\AttemptState;
use Modules\Quizzes\Enums\SubmittedBy;
use Modules\Quizzes\Queries\AttemptQuery;

/**
 * One time that a student takes a quiz. While it is in progress, the newest answers are in ExamStore and not here.
 *
 * @property-read int $id
 * @property-read int $quiz_id
 * @property-read int $user_id
 * @property-read CarbonImmutable $started_at
 * @property-read CarbonImmutable|null $deadline_at
 * @property-read CarbonImmutable|null $submitted_at the official time, never after the deadline
 * @property-read CarbonImmutable|null $submit_received_at
 * @property-read CarbonImmutable|null $last_saved_at
 * @property-read int $flushed_seq answers up to this number are in this database
 * @property-read int $number 0 for a preview
 * @property-read int $current_page
 * @property-read bool $is_preview
 * @property-read bool $is_counted
 * @property-read AttemptState $state
 * @property-read SubmittedBy|null $submitted_by
 * @property-read float|null $total_mark null while a question still needs a person
 * @property-read string|null $receipt_code
 * @property-read Quiz $quiz
 *
 * @method static AttemptQuery query()
 */
#[Table('quiz_attempts')]
#[UseEloquentBuilder(AttemptQuery::class)]
final class Attempt extends Model
{
    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'started_at' => 'immutable_datetime',
            'deadline_at' => 'immutable_datetime',
            'submitted_at' => 'immutable_datetime',
            'submit_received_at' => 'immutable_datetime',
            'last_saved_at' => 'immutable_datetime',
            'is_preview' => 'boolean',
            'is_counted' => 'boolean',
            'state' => AttemptState::class,
            'submitted_by' => SubmittedBy::class,
            'total_mark' => 'float',
        ];
    }
}
