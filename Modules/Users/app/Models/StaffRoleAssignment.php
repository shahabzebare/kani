<?php

declare(strict_types=1);

namespace Modules\Users\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Users\Database\Factories\StaffRoleAssignmentFactory;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Queries\StaffRoleAssignmentQuery;

/**
 * @property-read int $id
 * @property-read int $user_id
 * @property-read StaffRole $role
 * @property-read int|null $org_unit_id
 * @property-read string $source
 * @property-read int|null $assigned_by
 * @property-read CarbonImmutable $created_at
 * @property-read User $user
 * @property-read User|null $assigner
 *
 * @method static StaffRoleAssignmentQuery query()
 */
#[Table('staff_roles')]
#[UseEloquentBuilder(StaffRoleAssignmentQuery::class)]
#[UseFactory(StaffRoleAssignmentFactory::class)]
final class StaffRoleAssignment extends Model
{
    /** @use HasFactory<StaffRoleAssignmentFactory> */
    use HasFactory;

    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    public function casts(): array
    {
        return [
            'role' => StaffRole::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
