<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Modules\Assignments\Services\CampusClock;
use Spatie\LaravelData\Data;

final class ExtensionFormData extends Data
{
    /**
     * @param  list<int>  $studentIds
     */
    public function __construct(
        /** "2027-01-03T23:59", at the university's clock. */
        public readonly string $dueAt,
        /** For staff. Students never see it. */
        public readonly string $reason,
        public readonly array $studentIds = [],
        /** In place of students. */
        public readonly ?int $groupId = null,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'dueAt' => ['required', 'date_format:'.CampusClock::FORMAT],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'studentIds' => ['required_without:groupId', 'prohibits:groupId', 'array', 'list', 'max:100'],
            'studentIds.*' => ['integer', 'distinct'],
            'groupId' => ['nullable', 'integer'],
        ];
    }
}
