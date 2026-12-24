<?php

declare(strict_types=1);

namespace Modules\Assignments\Models;

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Assignments\Casts\IntervalMinutes;
use Modules\Assignments\Database\Factories\LatePenaltyStepFactory;
use Modules\Assignments\Queries\LatePenaltyStepQuery;

/**
 * @property-read int $policy_id
 * @property-read int $position
 * @property-read int|null $late_up_to minutes, null on the last step, which covers everything later
 * @property-read float $penalty_percent
 *
 * @method static LatePenaltyStepQuery query()
 */
#[UseEloquentBuilder(LatePenaltyStepQuery::class)]
#[UseFactory(LatePenaltyStepFactory::class)]
#[WithoutIncrementing]
#[WithoutTimestamps]
final class LatePenaltyStep extends Model
{
    /** @use HasFactory<LatePenaltyStepFactory> */
    use HasFactory;

    protected $primaryKey = 'policy_id';

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['late_up_to' => IntervalMinutes::class, 'penalty_percent' => 'float'];
    }
}
