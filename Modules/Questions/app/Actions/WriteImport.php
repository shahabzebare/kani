<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Questions\Enums\ImportItemStatus;
use Modules\Questions\Enums\ImportStatus;
use Modules\Questions\Enums\VersionSource;
use Modules\Questions\Enums\VersionStatus;
use Modules\Questions\Models\Bank;
use Modules\Questions\Models\Category;
use Modules\Questions\Models\ImportBatch;
use Modules\Questions\Models\ImportCategory;
use Modules\Questions\Models\ImportItem;
use Modules\Questions\Models\Question;
use Modules\Questions\Models\Tag;
use Modules\Questions\Models\Version;
use Modules\Questions\Models\VersionFile;
use Modules\Questions\Services\CategoryTree;
use Modules\Questions\Services\ImportContents;
use Modules\Questions\Services\QuestionBanks;

/**
 * Writes the chosen questions of an import into the bank: all of them or none.
 */
final readonly class WriteImport
{
    /** Undo is possible for this long. */
    public const int UNDO_DAYS = 30;

    private const int CHUNK = 500;

    public function __construct(
        private QuestionBanks $banks,
        private ImportContents $contents,
    ) {}

    public function handle(int $batchId, bool $asDrafts, int $userId): void
    {
        DB::transaction(function () use ($batchId, $asDrafts, $userId): void {
            $batch = ImportBatch::query()->lockedAt($batchId, ImportStatus::Committing);

            if (! $batch instanceof ImportBatch) {
                return;
            }

            // One change to a tree of categories at a time, as in SaveCategory.
            Bank::query()->whereKey($batch->bank_id)->lockForUpdate()->firstOrFail();
            $target = $batch->target_category_id ?? CategoryTree::of($batch->bank_id)->inOrder()[0]->id;
            $categories = $this->categories($batch, $target);

            ImportItem::query()->ofBatch($batch->id)->wanted()->chunkById(self::CHUNK, function (Collection $items) use ($batch, $asDrafts, $userId, $target, $categories): void {
                $this->write($batch, array_values($items->all()), $asDrafts, $userId, $target, $categories);
            });

            ImportItem::query()->ofBatch($batch->id)
                ->whereIn('status', ImportItemStatus::open())
                ->update(['status' => ImportItemStatus::Skipped, 'is_wanted' => false, 'payload' => null]);
            $this->contents->deleteStagedImages($batch);

            $batch->update([
                'status' => ImportStatus::Completed,
                'counts' => ImportItem::query()->ofBatch($batch->id)->countsByStatus(),
                'expires_at' => now()->addDays(self::UNDO_DAYS),
            ]);
        });
    }

    /**
     * Makes the planned categories that get questions, and those above them.
     *
     * @return array<int, int> category of the bank by category of the import
     */
    private function categories(ImportBatch $batch, int $target): array
    {
        $planned = ImportCategory::query()->ofBatch($batch->id)->orderBy('id')->get()->keyBy('id');
        $needed = [];

        foreach (ImportItem::query()->ofBatch($batch->id)->wanted()->whereNotNull('import_category_id')->distinct()->pluck('import_category_id') as $id) {
            // A category that goes to an existing one needs nothing above it.
            while (is_int($id) && ! isset($needed[$id])) {
                $needed[$id] = true;
                $category = $planned->get($id);
                $id = $category?->existing_category_id === null ? $category?->parent_id : null;
            }
        }

        $found = [];

        // Parents have lower ids, so they are there before their children.
        foreach ($planned->only(array_keys($needed)) as $category) {
            $found[$category->id] = $category->existing_category_id
                ?? $this->category($batch->bank_id, $category, $category->parent_id === null ? $target : $found[$category->parent_id]);
        }

        return $found;
    }

    private function category(int $bankId, ImportCategory $planned, int $parentId): int
    {
        $parent = Category::query()->whereKey($parentId)->firstOrFail();

        // The teacher may have chosen a parent that is deeper than the one in the plan.
        if ($parent->depth >= CategoryTree::DEEPEST) {
            return $parent->id;
        }

        $category = Category::query()->firstOrCreate(['bank_id' => $bankId, 'parent_id' => $parent->id, 'name_key' => $this->banks->key($planned->name)], [
            'name' => $planned->name,
            'description' => $planned->description,
            'idnumber' => Category::query()->inBank($bankId)->where('idnumber', $planned->idnumber)->exists() ? null : $planned->idnumber,
            'position' => Category::query()->inBank($bankId)->count(),
            'depth' => $parent->depth + 1,
        ]);

        if ($category->wasRecentlyCreated) {
            $planned->update(['created_category_id' => $category->id]);
        }

        return $category->id;
    }

    /**
     * A few queries for hundreds of questions. SaveQuestion needs about ten for each.
     *
     * @param  list<ImportItem>  $items
     * @param  array<int, int>  $categories
     */
    private function write(ImportBatch $batch, array $items, bool $asDrafts, int $userId, int $target, array $categories): void
    {
        $questionIds = $this->newIds('questions', count($items));
        $versionIds = $this->newIds('question_versions', count($items));
        $taken = Question::query()->where('bank_id', $batch->bank_id)
            ->whereIn('idnumber', array_filter(array_map(fn (ImportItem $item): ?string => $item->payload['idnumber'] ?? null, $items)))
            ->pluck('idnumber')->all();
        $questions = [];
        $versions = [];
        $files = [];
        $tags = [];
        $made = [];

        foreach ($items as $index => $item) {
            $payload = $item->payload;

            if ($payload === null) {
                continue;
            }

            [$questionId, $versionId] = [$questionIds[$index], $versionIds[$index]];
            $made[$item->id] = $questionId;
            $status = $asDrafts ? VersionStatus::Draft : VersionStatus::from($payload['status']);

            $questions[] = [
                'id' => $questionId,
                'bank_id' => $batch->bank_id,
                'category_id' => $item->import_category_id === null ? $target : $categories[$item->import_category_id],
                'type' => $item->type?->value,
                // The database checks these two at the end, when the versions are there.
                'latest_version_id' => $versionId,
                'usable_version_id' => $status === VersionStatus::Draft ? null : $versionId,
                'idnumber' => in_array($payload['idnumber'], $taken, true) ? null : $payload['idnumber'],
                'created_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $versions[] = [
                'id' => $versionId,
                'question_id' => $questionId,
                'version' => 1,
                'status' => $status->value,
                'name' => $payload['name'],
                'text' => $payload['text'],
                'general_feedback' => $payload['general_feedback'],
                'default_mark' => $payload['default_mark'],
                'content' => json_encode($payload['content'], JSON_THROW_ON_ERROR),
                'search_text' => $payload['search_text'],
                'source' => VersionSource::Import->value,
                'created_by' => $userId,
                'status_changed_by' => $userId,
                'status_changed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            foreach ($payload['files'] as $fileId) {
                $files[] = ['question_version_id' => $versionId, 'file_id' => $fileId];
            }

            foreach ($payload['tags'] as $tag) {
                $tags[$this->banks->key($tag)]['name'] ??= $tag;
                $tags[$this->banks->key($tag)]['questions'][$questionId] = true;
            }
        }

        Question::query()->insert($questions);
        Version::query()->insert($versions);
        VersionFile::query()->insert($files);
        $this->tag($batch->bank_id, $tags);

        DB::update(
            "UPDATE question_import_items i SET created_question_id = made.question_id, status = 'imported', payload = NULL
             FROM unnest(?::bigint[], ?::bigint[]) AS made (item_id, question_id) WHERE i.id = made.item_id",
            [$this->list(array_keys($made)), $this->list(array_values($made))],
        );
    }

    /**
     * @param  array<array-key, array{name: string, questions: array<int, true>}>  $tags  by name key
     */
    private function tag(int $bankId, array $tags): void
    {
        unset($tags['']);
        $keys = array_map(strval(...), array_keys($tags));

        Tag::query()->insertOrIgnore(array_map(
            fn (string $key, array $tag): array => ['bank_id' => $bankId, 'name' => $tag['name'], 'name_key' => $key],
            $keys,
            array_values($tags),
        ));

        foreach (Tag::query()->inBank($bankId)->whereIn('name_key', $keys)->get() as $tag) {
            $tag->questions()->attach(array_keys($tags[$tag->name_key]['questions']));
        }
    }

    /**
     * Takes ids before the rows are written, so that questions and versions can point at each other.
     *
     * @param  'questions'|'question_versions'  $table
     * @return list<int>
     */
    private function newIds(string $table, int $count): array
    {
        $rows = DB::select("SELECT nextval(pg_get_serial_sequence(?, 'id')) AS id FROM generate_series(1, ?)", [$table, $count]);

        return array_values(array_map(fn (mixed $row): int => is_object($row) && isset($row->id) && is_int($row->id) ? $row->id : 0, $rows));
    }

    /**
     * @param  list<int>  $ids
     */
    private function list(array $ids): string
    {
        return '{'.implode(',', $ids).'}';
    }
}
