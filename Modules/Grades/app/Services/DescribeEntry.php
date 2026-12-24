<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use Modules\Grades\Data\CellData;
use Modules\Grades\Data\EntryDetailsData;
use Modules\Grades\Data\HistoryFilterData;
use Modules\Grades\Models\GradeEntry;
use Modules\Grades\Models\GradeItem;
use Modules\Users\Contracts\UserDirectory;

final readonly class DescribeEntry
{
    private const int LINES = 10;

    public function __construct(
        private GradebookRows $rows,
        private HistoryReader $history,
        private UserDirectory $users,
    ) {}

    public function describe(GradeItem $item, int $userId): EntryDetailsData
    {
        $entry = GradeEntry::query()->inColumns([$item->id])->ofStudents([$userId])->first();
        $author = $entry?->overridden_by;

        return new EntryDetailsData(
            cell: $entry instanceof GradeEntry ? $this->rows->cell($item, $entry, false) : new CellData(null, 0, []),
            isManual: $item->content_item_id === null,
            isLocked: $item->locked_at !== null,
            activityPoints: $entry?->activity_points === null ? null : Decimal::short($entry->activity_points),
            overrideReason: $entry?->override_reason,
            overriddenBy: $author === null ? null : $this->users->findMany([$author])[$author]->name ?? null,
            overriddenAt: $entry?->overridden_at,
            excludedReason: $entry?->excluded_reason,
            isReasonVisible: $entry->exclusion_reason_visible ?? false,
            withheldReason: $entry?->withheld_reason,
            feedback: $entry?->feedback,
            history: $this->history->page($item->course_id, new HistoryFilterData($userId, $item->id), perPage: self::LINES)['lines'],
        );
    }
}
