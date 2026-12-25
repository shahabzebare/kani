<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Spatie\LaravelData\Data;

final class ReleaseFormData extends Data
{
    /**
     * @param  list<int>|null  $studentIds  null for everyone who has a grade
     */
    public function __construct(
        public readonly ?array $studentIds = null,
        /** Without student ids: only the people of this group. */
        public readonly ?int $group = null,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'studentIds' => ['nullable', 'array', 'list', 'max:100'],
            'studentIds.*' => ['integer'],
        ];
    }
}
