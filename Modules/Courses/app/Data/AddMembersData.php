<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Modules\Courses\Enums\CourseRole;
use Spatie\LaravelData\Data;

final class AddMembersData extends Data
{
    /**
     * @param  list<int>  $userIds
     */
    public function __construct(
        public readonly array $userIds,
        public readonly CourseRole $role,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['userIds' => ['required', 'array', 'min:1', 'max:200'], 'userIds.*' => ['integer']];
    }
}
