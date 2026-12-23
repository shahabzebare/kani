<?php

declare(strict_types=1);

namespace Modules\Courses\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Courses\Enums\FilePurpose;
use Modules\Courses\Models\ContentItemFile;

/**
 * @extends Factory<ContentItemFile>
 */
final class ContentItemFileFactory extends Factory
{
    protected $model = ContentItemFile::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['purpose' => FilePurpose::Main];
    }
}
