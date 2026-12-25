<?php

declare(strict_types=1);

namespace Modules\Assignments\Data;

use Modules\Assignments\Enums\QueueFilter;
use Modules\Assignments\Enums\QueueSort;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

/**
 * Which students the grading queue shows. The grader page keeps it, so that "Next" follows the same list.
 */
final class QueueFilterData extends Data
{
    public function __construct(
        public readonly QueueFilter $filter = QueueFilter::All,
        public readonly QueueSort $sort = QueueSort::Name,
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

    /**
     * For links that keep the list.
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        return array_filter([
            'filter' => $this->filter === QueueFilter::All ? '' : $this->filter->value,
            'sort' => $this->sort === QueueSort::Name ? '' : $this->sort->value,
            'search' => $this->search ?? '',
            'group' => (string) $this->group,
        ], fn (string $value): bool => $value !== '');
    }
}
