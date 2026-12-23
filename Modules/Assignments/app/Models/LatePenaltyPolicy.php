<?php

declare(strict_types=1);

namespace Modules\Assignments\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Assignments\Database\Factories\LatePenaltyPolicyFactory;
use Modules\Assignments\Queries\LatePenaltyPolicyQuery;

/**
 * Late rules of one unit, course or assignment, or of the whole university when all three are null.
 *
 * @property-read int $id
 * @property-read int|null $org_unit_id
 * @property-read int|null $course_id
 * @property-read int|null $assignment_id
 * @property-read CarbonImmutable $updated_at
 *
 * @method static LatePenaltyPolicyQuery query()
 */
#[UseEloquentBuilder(LatePenaltyPolicyQuery::class)]
#[UseFactory(LatePenaltyPolicyFactory::class)]
final class LatePenaltyPolicy extends Model
{
    /** @use HasFactory<LatePenaltyPolicyFactory> */
    use HasFactory;

    public const null CREATED_AT = null;

    /**
     * @return HasMany<LatePenaltyStep, $this>
     */
    public function steps(): HasMany
    {
        return $this->hasMany(LatePenaltyStep::class, 'policy_id')->orderBy('position');
    }
}
