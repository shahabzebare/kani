<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Courses\Models\CourseMember;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;

/**
 * People to choose from while a name is typed.
 */
final readonly class PeopleSearch
{
    public function __construct(private UserDirectory $users) {}

    /**
     * @param  int|null  $courseId  says who is in this course already
     * @return list<array{id: int, name: string, initials: string, detail: string, isMember: bool}>
     */
    public function find(string $text, ?int $courseId = null): array
    {
        $found = $this->users->search(mb_substr(mb_trim($text), 0, 100));
        $present = $courseId === null ? [] : CourseMember::query()->inCourse($courseId)->enrolled()
            ->whereIn('user_id', array_map(fn (UserSummaryData $user): int => $user->id, $found))
            ->userIds();

        return array_map(fn (UserSummaryData $user): array => [
            'id' => $user->id,
            'name' => $user->name,
            'initials' => $user->initials,
            'detail' => $user->studentNumber ?? $user->username,
            'isMember' => in_array($user->id, $present, true),
        ], $found);
    }
}
