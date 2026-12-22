<?php

declare(strict_types=1);

namespace Modules\Files\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Files\Enums\ScanStatus;
use Modules\Files\Models\FileBlob;

/**
 * @extends Factory<FileBlob>
 */
final class FileBlobFactory extends Factory
{
    protected $model = FileBlob::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sha256' => fake()->unique()->sha256(),
            'size_bytes' => fake()->numberBetween(1_000, 5_000_000),
            'mime_type' => 'application/pdf',
            'disk' => 'local',
            'scan_status' => ScanStatus::Skipped,
        ];
    }
}
