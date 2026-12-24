<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Models\Bank;
use Modules\Questions\Models\Category;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Models\ImportCategory;
use Modules\Questions\Models\ImportItem;
use Modules\Questions\Models\Question;
use Modules\Questions\Services\QuestionFingerprint;
use Modules\Questions\Services\QuestionUses;

/**
 * Takes the questions of an import out of the bank again. Those that are in a quiz or were changed since stay.
 */
final readonly class UndoImport
{
    public function __construct(
        private DeleteQuestions $deleteQuestions,
        private QuestionUses $uses,
        private QuestionFingerprint $fingerprint,
    ) {}

    public function handle(int $batchId, int $userId): void
    {
        DB::transaction(function () use ($batchId, $userId): void {
            $batch = ImportBatch::query()->lockedAt($batchId, ImportStatus::Completed);

            if (! $batch instanceof ImportBatch) {
                return;
            }

            Bank::query()->whereKey($batch->bank_id)->lockForUpdate()->firstOrFail();
            [$unchanged, $kept] = [[], 0];

            foreach (ImportItem::query()->ofBatch($batch->id)->whereNotNull('created_question_id')->get(['created_question_id', 'fingerprint'])->chunk(500) as $items) {
                $imported = array_column($items->all(), 'fingerprint', 'created_question_id');
                $questions = Question::query()->whereKey(array_keys($imported))->with('latest')->lockForUpdate()->get();
                $uses = $this->uses->of(array_values(array_map(fn (Question $question): int => $question->id, $questions->all())));
                $now = $this->fingerprint->ofQuestions(array_values($questions->all()));

                foreach ($questions as $question) {
                    if ($question->latest->version === 1 && $uses[$question->id] === [] && $now[$question->id] === $imported[$question->id]) {
                        $unchanged[] = $question->id;
                    } else {
                        $kept++;
                    }
                }
            }

            $this->deleteQuestions->handle($unchanged, $userId);
            $this->deleteCategories($batch);
            $batch->update(['status' => ImportStatus::Undone, 'counts' => [...$batch->counts, 'undone' => count($unchanged), 'kept' => $kept]]);
        });
    }

    /**
     * The categories that the import made, when nothing is in them. Children go before their parents.
     */
    private function deleteCategories(ImportBatch $batch): void
    {
        foreach (ImportCategory::query()->ofBatch($batch->id)->whereNotNull('created_category_id')->orderByDesc('id')->get() as $made) {
            $id = (int) $made->created_category_id;

            if (! $this->uses->drawsFrom($id)
                && ! Question::query()->where('category_id', $id)->exists()
                && ! Category::query()->where('parent_id', $id)->exists()) {
                Category::query()->whereKey($id)->delete();
            }
        }
    }
}
