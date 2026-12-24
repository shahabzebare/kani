<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Spatie\LaravelData\Data;

final class GradeFormData extends Data
{
    /**
     * @param  list<string>  $fileIds
     */
    public function __construct(
        /** The version the page showed, 0 when there was no grade yet. */
        public readonly int $version,
        /** As typed. ReadPoints understands the digits of every keyboard. */
        public readonly ?string $points = null,
        public readonly ?string $feedback = null,
        /** Marked-up files that go back to the student. */
        public readonly array $fileIds = [],
        public readonly bool $notify = true,
        /** Opens the next student after saving. */
        public readonly bool $next = false,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:0'],
            'points' => ['nullable', 'string', 'max:20'],
            'feedback' => ['nullable', 'string', 'max:60000'],
            'fileIds' => ['array', 'list', 'max:10'],
            'fileIds.*' => ['uuid'],
        ];
    }
}
