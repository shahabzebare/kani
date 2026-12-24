<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Data\CourseAccessData;

/**
 * Keeps a course off somebody's phone and out of their mailbox, or lets it back in. Urgent messages still arrive.
 */
final readonly class MuteCourse
{
    public function __construct(private CourseAccess $access) {}

    public function handle(int $userId, int $courseId, bool $isMuted): void
    {
        if (! $isMuted) {
            DB::table('course_notification_mutes')->where('user_id', $userId)->where('course_id', $courseId)->delete();

            return;
        }

        abort_if(! $this->access->course($courseId, $userId) instanceof CourseAccessData, 404);

        DB::table('course_notification_mutes')->upsert(['user_id' => $userId, 'course_id' => $courseId, 'muted_until' => null], ['user_id', 'course_id'], ['muted_until']);
    }
}
