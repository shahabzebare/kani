<?php

declare(strict_types=1);

namespace Modules\Courses\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Courses\Enums\LinkTarget;
use Modules\Courses\Models\ContentLink;

/**
 * @extends Factory<ContentLink>
 */
final class ContentLinkFactory extends Factory
{
    protected $model = ContentLink::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['url' => fake()->url(), 'open_in' => LinkTarget::NewTab];
    }
}
