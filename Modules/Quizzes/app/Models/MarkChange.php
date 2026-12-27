<?php

declare(strict_types=1);

namespace Modules\Quizzes\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Quizzes\Enums\MarkChangeKind;
use Modules\Quizzes\Queries\MarkChangeQuery;

/**
 * @property-read int $id
 * @property-read int $attempt_id
 * @property-read int|null $actor_id
 * @property-read int|null $regrade_id
 * @property-read int $position
 * @property-read MarkChangeKind $kind
 * @property-read float|null $old_mark
 * @property-read float|null $new_mark
 * @property-read string|null $comment
 * @property-read CarbonImmutable $created_at
 *
 * @method static MarkChangeQuery query()
 */
#[Table('quiz_mark_changes')]
#[UseEloquentBuilder(MarkChangeQuery::class)]
#[WithoutTimestamps]
final class MarkChange extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'kind' => MarkChangeKind::class,
            'old_mark' => 'float',
            'new_mark' => 'float',
            'created_at' => 'immutable_datetime',
        ];
    }
}
