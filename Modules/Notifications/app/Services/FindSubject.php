<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\ItemAccessData;

/**
 * Names the course or activity of a notification, as its readers see it. Null when they can't open it, because it is
 * hidden or deleted. Then they should not hear about it either.
 */
final readonly class FindSubject
{
    /** Asks for the next person when the first has just left the course. */
    private const int PEOPLE_ASKED = 5;

    public function __construct(private CourseAccess $access) {}

    /**
     * @param  list<int>  $userIds  people with the same role in the course
     */
    public function item(int $itemId, array $userIds): ?ItemAccessData
    {
        foreach (array_slice($userIds, 0, self::PEOPLE_ASKED) as $userId) {
            $access = $this->access->item($itemId, $userId);

            if ($access instanceof ItemAccessData) {
                return $access;
            }
        }

        return null;
    }

    /**
     * @param  list<int>  $userIds
     */
    public function course(int $courseId, array $userIds): ?CourseAccessData
    {
        foreach (array_slice($userIds, 0, self::PEOPLE_ASKED) as $userId) {
            $access = $this->access->course($courseId, $userId);

            if ($access instanceof CourseAccessData) {
                return $access;
            }
        }

        return null;
    }
}
