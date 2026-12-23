<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Modules\Courses\Enums\CourseRole;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class MemberFilterData extends Data
{
    public function __construct(
        public readonly ?string $search = null,
        public readonly ?CourseRole $role = null,
        #[Min(1)]
        public readonly int $page = 1,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:100']];
    }
}
