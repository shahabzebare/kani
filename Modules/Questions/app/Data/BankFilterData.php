<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Illuminate\Validation\Rule;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Enums\VersionStatus;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

final class BankFilterData extends Data
{
    public function __construct(
        /** With the categories below it. Null shows the whole bank. */
        public readonly ?int $category = null,
        public readonly ?QuestionKind $kind = null,
        /** Null shows drafts and ready questions, and leaves out retired ones. */
        public readonly ?VersionStatus $status = null,
        public readonly ?string $search = null,
        #[Min(1)]
        public readonly int $page = 1,
    ) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'kind' => ['nullable', Rule::enum(QuestionKind::class)],
            'status' => ['nullable', Rule::enum(VersionStatus::class)],
        ];
    }
}
