<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Core\Contracts\VersionedCache;
use Modules\Courses\Enums\CourseRole;
use Modules\Courses\Models\CourseMember;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Data\UserSummaryData;

/**
 * Who teaches a course and how many students it has, for the course header.
 */
final readonly class CoursePeople
{
    public function __construct(
        private VersionedCache $cache,
        private UserDirectory $users,
    ) {}

    /**
     * @return array{teachers: list<string>, students: int}
     */
    public function of(int $courseId): array
    {
        $people = $this->cache->remember($this->key($courseId), fn (): array => [
            'teachers' => CourseMember::query()->inCourse($courseId)->active()->withRole(CourseRole::Teacher)->orderBy('id')->userIds(),
            'students' => CourseMember::query()->inCourse($courseId)->active()->withRole(CourseRole::Student)->count(),
        ]);

        return ['teachers' => $this->names($people['teachers']), 'students' => $people['students']];
    }

    /**
     * Call it in every Action that changes a course's members.
     */
    public function forget(int $courseId): void
    {
        $this->cache->forget($this->key($courseId));
    }

    /**
     * @param  list<int>  $userIds
     * @return list<string>
     */
    private function names(array $userIds): array
    {
        return $userIds === []
            ? []
            : array_values(array_map(fn (UserSummaryData $user): string => $user->name, $this->users->findMany($userIds)));
    }

    private function key(int $courseId): string
    {
        return "courses:people:{$courseId}";
    }
}
