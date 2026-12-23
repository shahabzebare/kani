<?php

declare(strict_types=1);

namespace Modules\Courses\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Courses\Models\ContentPage;

/**
 * @extends Factory<ContentPage>
 */
final class ContentPageFactory extends Factory
{
    protected $model = ContentPage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['body' => '<p>'.fake()->sentence().'</p>'];
    }
}
