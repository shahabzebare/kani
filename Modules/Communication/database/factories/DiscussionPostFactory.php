<?php

declare(strict_types=1);

namespace Modules\Communication\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Communication\Models\DiscussionPost;

/**
 * A post whose followers were notified already.
 *
 * @extends Factory<DiscussionPost>
 */
final class DiscussionPostFactory extends Factory
{
    protected $model = DiscussionPost::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['body_html' => '<p>The page says both.</p>', 'body_text' => 'The page says both.', 'notify_at' => now(), 'notified_at' => now()];
    }
}
