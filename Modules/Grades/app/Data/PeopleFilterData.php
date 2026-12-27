<?php

declare(strict_types=1);

namespace Modules\Grades\Data;

use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class PeopleFilterData extends Data
{
    public function __construct(
        public readonly ?string $search = null,
        /** Null for everyone, GroupChoice::NO_GROUP for students without a group. */
        public readonly ?int $group = null,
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
