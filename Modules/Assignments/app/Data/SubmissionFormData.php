<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Spatie\LaravelData\Data;

/**
 * A student's work as the browser sends it, both for "Save draft" and for "Submit".
 */
final class SubmissionFormData extends Data
{
    /**
     * @param  list<string>  $fileIds
     */
    public function __construct(
        /** The version the page showed, 0 when there was nothing yet. */
        public readonly int $version,
        public readonly ?string $text = null,
        public readonly array $fileIds = [],
        /** False keeps a draft. */
        public readonly bool $submit = false,
        public readonly bool $acceptStatement = false,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'version' => ['required', 'integer', 'min:0'],
            'text' => ['nullable', 'string', 'max:900000'],
            'fileIds' => ['array', 'list', 'max:20'],
            'fileIds.*' => ['uuid'],
        ];
    }
}
