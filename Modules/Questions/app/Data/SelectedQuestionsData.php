<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Illuminate\Validation\Rule;
use Modules\Questions\Enums\VersionStatus;
use Spatie\LaravelData\Data;

/**
 * Questions ticked in the bank, and what to do with them.
 */
final class SelectedQuestionsData extends Data
{
    /**
     * @param  list<int>  $ids
     */
    public function __construct(
        public readonly array $ids,
        public readonly ?int $categoryId = null,
        public readonly VersionStatus $status = VersionStatus::Ready,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'list', 'max:500'],
            'ids.*' => ['integer'],
            'categoryId' => ['nullable', 'integer'],
            'status' => [Rule::enum(VersionStatus::class)],
        ];
    }
}
