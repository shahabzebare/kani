<?php

declare(strict_types=1);

namespace Modules\Users\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Users\Enums\ActivationAudience;
use Modules\Users\Queries\ActivationRunQuery;

/**
 * One time that staff gave a group of people access to their new accounts.
 *
 * @property-read int $id
 * @property-read int|null $org_unit_id
 * @property-read string|null $group_name
 * @property-read ActivationAudience $audience
 * @property-read bool $replaces_codes
 * @property-read int $valid_days
 * @property-read int|null $created_by
 * @property-read CarbonImmutable $created_at
 * @property-read User|null $creator
 * @property-read Collection<int, ActivationSheet> $sheets
 *
 * @method static ActivationRunQuery query()
 */
#[UseEloquentBuilder(ActivationRunQuery::class)]
final class ActivationRun extends Model
{
    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'audience' => ActivationAudience::class,
            'replaces_codes' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<ActivationSheet, $this>
     */
    public function sheets(): HasMany
    {
        return $this->hasMany(ActivationSheet::class, 'run_id')->orderBy('number');
    }
}
