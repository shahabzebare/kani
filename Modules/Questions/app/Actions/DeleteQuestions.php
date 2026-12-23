<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Questions\Enums\VersionStatus;
use Modules\Questions\Models\Question;
use Modules\Questions\Models\Version;
use Modules\Questions\Models\VersionFile;
use Modules\Questions\Services\QuestionFiles;
use Modules\Questions\Services\QuestionUses;

/**
 * Deletes questions. One that a quiz or an attempt uses is retired instead, so old exams stay complete.
 */
final readonly class DeleteQuestions
{
    public function __construct(
        private QuestionUses $uses,
        private QuestionFiles $files,
    ) {}

    /**
     * @param  list<int>  $questionIds
     * @return int how many were retired and not deleted
     */
    public function handle(array $questionIds, int $userId): int
    {
        return DB::transaction(function () use ($questionIds, $userId): int {
            // The lock keeps a quiz from adding one of them in the meantime.
            $questionIds = Question::query()->whereKey($questionIds)->orderBy('id')->lockForUpdate()->ids();
            $used = array_keys(array_filter($this->uses->of($questionIds)));
            $unused = array_values(array_diff($questionIds, $used));

            $fileIds = VersionFile::query()->ofVersions(Version::query()->ofQuestions($unused)->ids())->fileIds();
            Question::query()->whereKey($unused)->delete();
            $this->files->deleteUnused($fileIds);

            Version::query()->ofQuestions($used)->update([
                'status' => VersionStatus::Hidden,
                'approved_at' => DB::raw('coalesce(approved_at, now())'),
                'status_changed_by' => $userId,
                'status_changed_at' => now(),
            ]);
            Question::query()->refreshVersions($used);

            return count($used);
        });
    }
}
