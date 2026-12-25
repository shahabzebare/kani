<?php

declare(strict_types=1);

namespace Modules\Quizzes\Models;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Modules\Quizzes\Queries\RegradeResultQuery;

/**
 * A student whose points for the quiz change with a regrade. The primary key is the regrade and the student.
 *
 * @property-read int $regrade_id
 * @property-read int $user_id
 * @property-read float|null $old_points null while an answer waits for a person
 * @property-read float|null $new_points
 * @property-read bool $was_seen
 * @property-read bool $is_kept
 *
 * @method static RegradeResultQuery query()
 */
#[Table('quiz_regrade_results')]
#[UseEloquentBuilder(RegradeResultQuery::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class RegradeResult extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['old_points' => 'float', 'new_points' => 'float', 'was_seen' => 'boolean', 'is_kept' => 'boolean'];
    }
}
