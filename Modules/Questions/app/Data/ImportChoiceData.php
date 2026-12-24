<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Illuminate\Validation\Rule;
use Modules\Questions\Enums\ImportItemStatus;
use Spatie\LaravelData\Data;

/**
 * Which questions of a file to import or to leave out: some of them, or all with one status.
 */
final class ImportChoiceData extends Data
{
    /**
     * @param  list<int>  $ids
     */
    public function __construct(
        public readonly bool $isWanted,
        public readonly array $ids = [],
        public readonly ?ImportItemStatus $status = null,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'isWanted' => ['required', 'boolean'],
            'ids' => ['array', 'list', 'max:500'],
            'ids.*' => ['integer'],
            'status' => ['nullable', Rule::enum(ImportItemStatus::class)],
        ];
    }
}
