<?php

declare(strict_types=1);

namespace Modules\Communication\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Communication\Enums\AnnouncementScope;
use Modules\Communication\Enums\AnnouncementStatus;
use Modules\Communication\Models\Announcement;

/**
 * A published announcement in a course, whose readers were notified already.
 *
 * @extends Factory<Announcement>
 */
final class AnnouncementFactory extends Factory
{
    protected $model = Announcement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'scope' => AnnouncementScope::Course,
            'title' => 'Lab moved to room B12',
            'body_html' => '<p>From today the lab is in room B12.</p>',
            'body_text' => 'From today the lab is in room B12.',
            'status' => AnnouncementStatus::Published,
            'published_at' => now(),
            'notify_at' => now(),
            'notified_at' => now(),
        ];
    }
}
