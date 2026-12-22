<?php

declare(strict_types=1);

namespace Modules\Files\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Files\Models\File;
use Modules\Files\Models\FileBlob;

/**
 * An upload that no form has saved yet.
 *
 * @extends Factory<File>
 */
final class FileFactory extends Factory
{
    protected $model = File::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'blob_id' => FileBlob::factory(),
            'name' => fake()->word().'.pdf',
            'expires_at' => now()->addDay(),
        ];
    }

    public function linkedAs(string $table): self
    {
        return $this->state(['linked_as' => $table, 'expires_at' => null]);
    }
}
