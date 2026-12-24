<?php

declare(strict_types=1);

namespace Modules\Communication\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Communication\Models\DiscussionThread;

/**
 * A topic without posts. Talk in Tests\Support also makes the opening one.
 *
 * @extends Factory<DiscussionThread>
 */
final class DiscussionThreadFactory extends Factory
{
    protected $model = DiscussionThread::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['title' => 'Is the report due Sunday or Monday?', 'last_post_at' => now()];
    }
}
