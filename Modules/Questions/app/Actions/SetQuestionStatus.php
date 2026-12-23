<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Illuminate\Support\Facades\DB;
use Modules\Questions\Enums\VersionSource;
use Modules\Questions\Enums\VersionStatus;
use Modules\Questions\Models\Question;
use Modules\Questions\Models\Version;

/**
 * Changes the status of the newest version of each question. This never makes a new version.
 *
 * Making a retired question ready brings it back. Making an AI draft ready is a teacher's approval, and is recorded.
 */
final readonly class SetQuestionStatus
{
    /**
     * @param  list<int>  $questionIds
     */
    public function handle(array $questionIds, VersionStatus $status, int $userId): void
    {
        DB::transaction(function () use ($questionIds, $status, $userId): void {
            $latest = array_values(array_filter(
                Question::query()->whereKey($questionIds)->orderBy('id')->lockForUpdate()->pluck('latest_version_id')->all(),
                is_int(...),
            ));

            if ($status === VersionStatus::Ready) {
                Version::query()->whereKey($latest)
                    ->where('source', VersionSource::AiDraft)
                    ->whereNull('approved_at')
                    ->update(['approved_by' => $userId, 'approved_at' => now()]);
            }

            Version::query()->whereKey($latest)->update([
                'status' => $status,
                'status_changed_by' => $userId,
                'status_changed_at' => now(),
            ]);

            Question::query()->refreshVersions($questionIds);
        });
    }
}
