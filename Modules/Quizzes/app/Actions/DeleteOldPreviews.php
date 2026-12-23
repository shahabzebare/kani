<?php

declare(strict_types=1);

namespace Modules\Quizzes\Actions;

use Modules\Quizzes\Exam\ExamStore;
use Modules\Quizzes\Models\Attempt;

/**
 * Teachers' previews are only for looking.
 */
final readonly class DeleteOldPreviews
{
    public function __construct(private ExamStore $store) {}

    public function handle(): void
    {
        $ids = Attempt::query()->where('is_preview', true)->where('started_at', '<', now()->subDay())->ids();

        Attempt::query()->whereKey($ids)->delete();
        $this->store->forget($ids);
    }
}
