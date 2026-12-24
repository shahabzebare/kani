<?php

declare(strict_types=1);

namespace Modules\Users\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Users\Queries\ActivationSheetQuery;

/**
 * The people of a run whose slips are printed together.
 *
 * @property-read int $id
 * @property-read int $run_id
 * @property-read int $number
 * @property-read int|null $org_unit_id
 * @property-read int $prints
 * @property-read CarbonImmutable|null $printed_at
 * @property-read ActivationRun $run
 *
 * @method static ActivationSheetQuery query()
 */
#[UseEloquentBuilder(ActivationSheetQuery::class)]
#[WithoutTimestamps]
final class ActivationSheet extends Model
{
    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return ['printed_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<ActivationRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(ActivationRun::class);
    }
}
