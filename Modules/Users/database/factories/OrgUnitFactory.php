<?php

declare(strict_types=1);

namespace Modules\Users\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Users\Enums\OrgUnitType;
use Modules\Users\Models\OrgUnit;

/**
 * Makes the university itself, unless the unit is placed under another one.
 *
 * @extends Factory<OrgUnit>
 */
final class OrgUnitFactory extends Factory
{
    protected $model = OrgUnit::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $id = OrgUnit::query()->nextId();

        return [
            'id' => $id,
            'type' => OrgUnitType::University,
            'code' => fake()->unique()->bothify('U-####??'),
            'name' => ['en' => fake()->company()],
            'path' => $id,
        ];
    }

    public function under(OrgUnit $parent, OrgUnitType $type = OrgUnitType::Department): self
    {
        return $this->state(function () use ($parent, $type): array {
            $id = OrgUnit::query()->nextId();

            return ['id' => $id, 'parent_id' => $parent->id, 'type' => $type, 'path' => "{$parent->path}.{$id}"];
        });
    }
}
