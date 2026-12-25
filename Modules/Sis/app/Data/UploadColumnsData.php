<?php

declare(strict_types=1);

namespace Modules\Sis\Data;

use Illuminate\Validation\Rule;
use Modules\Sis\Enums\UploadField;
use Spatie\LaravelData\Data;

/**
 * How a person wants a file to be read.
 */
final class UploadColumnsData extends Data
{
    /**
     * @param  list<value-of<UploadField>|null>  $fields  what each column holds
     */
    public function __construct(
        public readonly array $fields,
        public readonly ?int $unitId = null,
        public readonly ?int $studentDigits = null,
        public readonly ?int $staffDigits = null,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'fields' => ['required', 'list'],
            'fields.*' => ['nullable', Rule::enum(UploadField::class)],
            'unitId' => ['nullable', 'integer'],
            'studentDigits' => ['nullable', 'integer', 'between:2,20'],
            'staffDigits' => ['nullable', 'integer', 'between:2,20'],
        ];
    }
}
