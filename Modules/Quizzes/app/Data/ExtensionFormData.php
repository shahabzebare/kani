<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Spatie\LaravelData\Data;

/**
 * What stays empty is as for the class.
 */
final class ExtensionFormData extends Data
{
    /**
     * @param  list<int>  $studentIds
     */
    public function __construct(
        /** For staff. Students never see it. */
        public readonly string $reason,
        /** "2027-01-20T09:00" on the university's clock. */
        public readonly ?string $opensAt = null,
        public readonly ?string $closesAt = null,
        public readonly ?int $extraMinutes = null,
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
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'opensAt' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'closesAt' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'extraMinutes' => ['nullable', 'integer', 'between:1,1440'],
            'studentIds' => ['required_without:groupId', 'prohibits:groupId', 'array', 'list', 'max:100'],
            'studentIds.*' => ['integer', 'distinct'],
            'groupId' => ['nullable', 'integer'],
        ];
    }
}
