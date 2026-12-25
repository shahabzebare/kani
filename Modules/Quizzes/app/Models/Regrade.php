<?php

declare(strict_types=1);

namespace Modules\Quizzes\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Modules\Quizzes\Enums\Correction;
use Modules\Quizzes\Enums\RegradeStatus;
use Modules\Quizzes\Queries\RegradeQuery;

/**
 * One correction of the marks of a whole quiz: calculated first, applied only after a teacher has seen the numbers.
 *
 * @property-read int $id
 * @property-read int $quiz_id
 * @property-read int|null $requested_by
 * @property-read int|null $confirmed_by
 * @property-read RegradeStatus $status
 * @property-read string $reason only for staff
 * @property-read list<array{questionId: int, correction: value-of<Correction>, versionId: int|null, name: string, number: int|null}> $changes
 * @property-read array<string, int>|null $summary see RegradeSummaryData
 * @property-read string|null $basis
 * @property-read int $checks
 * @property-read bool $was_outdated the numbers were calculated again, because something changed before they were applied
 * @property-read CarbonImmutable $created_at
 * @property-read CarbonImmutable|null $checked_at
 * @property-read CarbonImmutable|null $applied_at
 *
 * @method static RegradeQuery query()
 */
#[Table('quiz_regrades')]
#[UseEloquentBuilder(RegradeQuery::class)]
final class Regrade extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'status' => RegradeStatus::class,
            'changes' => 'array',
            'summary' => 'array',
            'was_outdated' => 'boolean',
            'created_at' => 'immutable_datetime',
            'checked_at' => 'immutable_datetime',
            'applied_at' => 'immutable_datetime',
        ];
    }
}
