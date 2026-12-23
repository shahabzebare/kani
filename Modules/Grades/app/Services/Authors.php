<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Illuminate\Support\Str;
use Modules\Courses\Contracts\CourseAccess;

final readonly class Authors
{
    public function __construct(private CourseAccess $courses) {}

    public function of(int $courseId, ?int $userId, string $source = 'gradebook'): Author
    {
        $role = $userId === null ? 'system' : $this->courses->course($courseId, $userId)?->role->value ?? 'staff';

        return new Author($userId, $role, $source, (string) Str::uuid7());
    }
}
