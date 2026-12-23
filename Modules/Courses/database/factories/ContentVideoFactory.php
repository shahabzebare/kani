<?php

declare(strict_types=1);

namespace Modules\Courses\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Courses\Models\ContentVideo;

/**
 * @extends Factory<ContentVideo>
 */
final class ContentVideoFactory extends Factory
{
    protected $model = ContentVideo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['provider' => 'youtube', 'provider_video_id' => 'dQw4w9WgXcQ', 'source_url' => 'https://youtu.be/dQw4w9WgXcQ'];
    }
}
