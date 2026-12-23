<?php

declare(strict_types=1);

namespace Modules\Quizzes\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Quizzes\Casts\Networks;
use Modules\Quizzes\Enums\GradeMethod;
use Modules\Quizzes\Enums\Navigation;
use Modules\Quizzes\Enums\QuizPreset;
use Modules\Quizzes\Enums\ReviewPreset;
use Modules\Quizzes\Queries\QuizQuery;

/**
 * @property-read int $id the content item's id
 * @property-read int $course_id
 * @property-read QuizPreset $preset
 * @property-read CarbonImmutable|null $opens_at
 * @property-read CarbonImmutable|null $closes_at
 * @property-read int|null $time_limit_seconds
 * @property-read int|null $attempts_allowed null: as many as they like
 * @property-read GradeMethod $grade_method
 * @property-read float $sum_marks of all questions; the maximum in the gradebook can differ
 * @property-read int $questions_per_page 0: all on one page
 * @property-read Navigation $navigation
 * @property-read bool $shuffle_choices
 * @property-read string|null $password
 * @property-read list<string> $allowed_networks
 * @property-read int $network_allowance_seconds how long after the deadline an answer may still arrive
 * @property-read ReviewPreset $review_preset
 * @property-read bool $anonymous_grading
 * @property-read int $layout_version goes up with each change to the questions
 * @property-read CarbonImmutable|null $marks_released_at when marks that waited for the closing time were released
 * @property-read Collection<int, QuizSection> $sections
 * @property-read Collection<int, QuizSlot> $slots
 *
 * @method static QuizQuery query()
 */
#[Table('quizzes')]
#[UseEloquentBuilder(QuizQuery::class)]
#[WithoutIncrementing]
final class Quiz extends Model
{
    /**
     * @return HasMany<QuizSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(QuizSection::class)->orderBy('position');
    }

    /**
     * @return HasMany<QuizSlot, $this>
     */
    public function slots(): HasMany
    {
        return $this->hasMany(QuizSlot::class)->orderBy('position');
    }

    public function isClosed(): bool
    {
        return $this->closes_at instanceof CarbonImmutable && $this->closes_at->isNowOrPast();
    }

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'preset' => QuizPreset::class,
            'opens_at' => 'immutable_datetime',
            'closes_at' => 'immutable_datetime',
            'grade_method' => GradeMethod::class,
            'sum_marks' => 'float',
            'navigation' => Navigation::class,
            'password' => 'encrypted',
            'allowed_networks' => Networks::class,
            'review_preset' => ReviewPreset::class,
            'marks_released_at' => 'immutable_datetime',
        ];
    }
}
