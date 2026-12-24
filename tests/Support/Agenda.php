<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Modules\Courses\Models\ContentItem;
use Modules\Courses\Models\Course;
use Modules\Users\Models\User;

/**
 * Quizzes with dates and the attempts at them, for tests that don't need questions.
 */
final class Agenda
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $item
     */
    public static function quiz(Course $course, array $attributes = [], array $item = []): int
    {
        $content = ContentItem::factory()->in(Campus::section($course))->createOne(['type' => 'quiz', 'title' => 'Midterm', ...$item]);
        DB::table('quizzes')->insert(['id' => $content->id, 'course_id' => $course->id, ...$attributes]);

        return $content->id;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function attempt(int $quizId, User $user, string $state, array $attributes = []): void
    {
        $isDone = $state !== 'in_progress';

        DB::table('quiz_attempts')->insert([
            'quiz_id' => $quizId,
            'user_id' => $user->id,
            'state' => $state,
            'number' => 1,
            'layout_version' => 1,
            'started_at' => now()->subHour(),
            'submitted_at' => $isDone ? now()->subMinutes(10) : null,
            'submitted_by' => $isDone ? 'student' : null,
            ...$attributes,
        ]);
    }
}
