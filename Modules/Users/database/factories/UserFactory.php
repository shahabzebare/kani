<?php

declare(strict_types=1);

namespace Modules\Users\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Users\Enums\AccountStatus;
use Modules\Users\Enums\StaffRole;
use Modules\Users\Models\OrgUnit;
use Modules\Users\Models\StaffRoleAssignment;
use Modules\Users\Models\User;
use Modules\Users\Services\BuildSearchText;
use Modules\Users\Services\NormaliseText;

/**
 * @extends Factory<User>
 */
final class UserFactory extends Factory
{
    /** Cheap to make and to check. PasswordHasher replaces it on the first sign-in, like an imported one. */
    private const string PASSWORD_HASH = '$2y$04$JyQ7aoUbgTWa9W6/kzhWUuqootK3mELIrVSVME4Td3UDfvcHPjlje';

    protected $model = User::class;

    /**
     * The password is "password".
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->numerify('s########'),
            'password' => self::PASSWORD_HASH,
            'given_name' => fake()->firstName(),
            'father_name' => fake()->firstName(),
            'name_search' => $this->searchText(...),
            'status' => AccountStatus::Active,
        ];
    }

    public function configure(): self
    {
        // So that every column is there, as on a user read from the database.
        return $this->afterCreating(fn (User $user): User => $user->refresh());
    }

    /**
     * Gives the person a staff role, on one unit for an organisation role.
     */
    public function staff(StaffRole $role, ?OrgUnit $unit = null): self
    {
        return $this->afterCreating(function (User $user) use ($role, $unit): void {
            StaffRoleAssignment::factory()->create(['user_id' => $user->id, 'role' => $role, 'org_unit_id' => $unit?->id]);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function searchText(array $attributes): string
    {
        return new BuildSearchText(new NormaliseText)->from($attributes);
    }
}
