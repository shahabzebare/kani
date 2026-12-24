<?php

declare(strict_types=1);

namespace Modules\Grades\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Models\GradeEvent;

/**
 * @extends Factory<GradeEvent>
 */
final class GradeEventFactory extends Factory
{
    protected $model = GradeEvent::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['actor_role' => 'system', 'source' => 'gradebook', 'event_type' => GradeEventType::MarkSet];
    }
}
