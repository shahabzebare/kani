<?php

declare(strict_types=1);

namespace Modules\Quizzes\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Quizzes\Queries\QuizSlotQuery;

/**
 * One place in a quiz: a chosen question, or one drawn at random from a category for each student.
 *
 * @property-read int $id
 * @property-read int $quiz_id
 * @property-read int $section_id
 * @property-read int|null $question_id
 * @property-read int|null $random_category_id
 * @property-read bool $random_include_subcategories
 * @property-read int $position
 * @property-read int $page
 * @property-read float $max_mark
 * @property-read bool $is_counted false when a teacher took the question out of the total afterwards
 *
 * @method static QuizSlotQuery query()
 */
#[Table('quiz_slots')]
#[UseEloquentBuilder(QuizSlotQuery::class)]
#[WithoutTimestamps]
final class QuizSlot extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'random_include_subcategories' => 'boolean',
            'max_mark' => 'float',
            'is_counted' => 'boolean',
        ];
    }
}
