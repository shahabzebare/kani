<?php

declare(strict_types=1);

namespace Modules\Quizzes\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Quizzes\Queries\QuizSectionQuery;

/**
 * Questions that stay together, or are shuffled together.
 *
 * @property-read int $id
 * @property-read int $quiz_id
 * @property-read int $position
 * @property-read bool $shuffle_questions
 *
 * @method static QuizSectionQuery query()
 */
#[Table('quiz_sections')]
#[UseEloquentBuilder(QuizSectionQuery::class)]
#[WithoutTimestamps]
final class QuizSection extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'shuffle_questions' => 'boolean',
        ];
    }
}
