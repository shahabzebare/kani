<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Modules\Questions\Data\ImportChoiceData;
use Modules\Questions\Enums\ImportItemStatus;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Models\ImportItem;
use Modules\Questions\Queries\ImportItemQuery;

/**
 * Takes questions of a file into the import, or leaves them out. Those that can't be imported stay out.
 */
final readonly class ChooseImportItems
{
    public function handle(ImportBatch $batch, ImportChoiceData $choice): void
    {
        if ($batch->status !== ImportStatus::PreviewReady) {
            return;
        }

        ImportItem::query()->ofBatch($batch->id)
            ->whereIn('status', ImportItemStatus::open())
            ->when(
                $choice->status instanceof ImportItemStatus,
                fn (ImportItemQuery $items): ImportItemQuery => $items->where('status', $choice->status),
                fn (ImportItemQuery $items): ImportItemQuery => $items->whereKey($choice->ids),
            )
            ->update(['is_wanted' => $choice->isWanted]);
    }
}
