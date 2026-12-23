<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Modules\Grades\Data\GradebookSettingsData;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Services\Authors;
use Modules\Grades\Services\ColumnFacts;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\GradeHistory;

final readonly class SaveGradebookSettings
{
    public function __construct(
        private Gradebooks $gradebooks,
        private Authors $authors,
        private GradeHistory $history,
        private ColumnFacts $facts,
    ) {}

    public function handle(int $courseId, GradebookSettingsData $form, int $actorId): void
    {
        $this->gradebooks->edit($courseId, function () use ($courseId, $form, $actorId): void {
            $gradebook = $this->gradebooks->open($courseId);
            $fields = ['max_points', 'pass_percent', 'display_decimals', 'allow_over_max'];
            $before = $gradebook->only($fields);
            $gradebook->update([
                'max_points' => $form->maxPoints,
                'pass_percent' => $form->passPercent,
                'display_decimals' => $form->displayDecimals,
                'allow_over_max' => $form->allowOverMax,
            ]);
            [$old, $new] = $this->facts->difference($before, $gradebook->only($fields));

            if ($new !== []) {
                $this->history->write($this->authors->of($courseId, $actorId), GradeEventType::GradebookChanged, $courseId, old: $old, new: $new);
            }
        });
    }
}
