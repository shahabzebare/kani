<?php

declare(strict_types=1);

namespace Modules\Quizzes\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Quizzes\Queries\AttemptQuestionQuery;

/**
 * The primary key is the attempt and the position, so find rows with the query builder.
 *
 * @property-read int $attempt_id
 * @property-read int $slot_id
 * @property-read int $question_version_id
 * @property-read int $position
 * @property-read int $page
 * @property-read int $grading_revision goes up with each mark a person gives
 * @property-read bool $answered
 * @property-read bool $flagged
 * @property-read bool $needs_grading
 * @property-read float $max_mark
 * @property-read float|null $auto_mark
 * @property-read float|null $manual_mark counts instead of the automatic mark
 * @property-read list<string>|null $presentation ids of the choices in the order this student sees
 * @property-read array<string, mixed>|null $response see AnswerData
 * @property-read string|null $manual_comment
 * @property-read Attempt $attempt
 *
 * @method static AttemptQuestionQuery query()
 */
#[Table('quiz_attempt_questions')]
#[UseEloquentBuilder(AttemptQuestionQuery::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class AttemptQuestion extends Model
{
    /**
     * @return BelongsTo<Attempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }

    /**
     * The mark that counts.
     */
    public function mark(): ?float
    {
        return $this->manual_mark ?? $this->auto_mark;
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'answered' => 'boolean',
            'flagged' => 'boolean',
            'needs_grading' => 'boolean',
            'max_mark' => 'float',
            'auto_mark' => 'float',
            'manual_mark' => 'float',
            'presentation' => 'array',
            'response' => 'array',
        ];
    }
}
