<?php

declare(strict_types=1);

namespace Modules\Users\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;

/**
 * @extends Factory<StaffRoleAssignment>
 */
final class StaffRoleAssignmentFactory extends Factory
{
    protected $model = StaffRoleAssignment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'role' => StaffRole::Registrar,
        ];
    }
}
