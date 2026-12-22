<?php

declare(strict_types=1);

namespace Modules\Users\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Users\Database\Factories\OrgUnitFactory;
use Modules\Users\Enums\OrgUnitStatus;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Queries\OrgUnitQuery;

/**
 * @property-read int $id
 * @property-read int|null $parent_id
 * @property-read OrgUnitType $type
 * @property-read string $code
 * @property-read string|null $sis_code
 * @property-read array<string, string> $name one entry per language
 * @property-read string $path the ids from the university down to this unit, such as "1.4.9"
 * @property-read bool $is_visible
 * @property-read OrgUnitStatus $status
 * @property-read int $sort_order
 * @property-read CarbonImmutable $created_at
 * @property-read CarbonImmutable $updated_at
 *
 * @method static OrgUnitQuery query()
 */
#[UseEloquentBuilder(OrgUnitQuery::class)]
#[UseFactory(OrgUnitFactory::class)]
final class OrgUnit extends Model
{
    /** @use HasFactory<OrgUnitFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'type' => OrgUnitType::class,
            'name' => 'array',
            'status' => OrgUnitStatus::class,
        ];
    }
}
