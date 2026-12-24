<?php

declare(strict_types=1);

namespace Modules\Grades\Actions;

use Carbon\CarbonImmutable;
use Modules\Grades\Data\ReleaseFormData;
use Modules\Grades\Enums\GradeEventType;
use Modules\Grades\Enums\ReleaseState;
use Modules\Grades\Models\GradeCategory;
use Modules\Grades\Models\GradeItem;
use Modules\Grades\Services\Author;
use Modules\Grades\Services\Authors;
use Modules\Grades\Services\CampusClock;
use Modules\Grades\Services\Gradebooks;
use Modules\Grades\Services\GradeHistory;
use Modules\Grades\Services\OutlineReader;
use Modules\Grades\Services\ReleaseNotices;
use Modules\Grades\Services\ReleasePlan;

/**
 * Shows a column or a whole category to students, hides it, or plans it for later.
 */
final readonly class SetRelease
{
    public function __construct(
        private Gradebooks $gradebooks,
        private OutlineReader $outlines,
        private ReleasePlan $plan,
        private ReleaseNotices $notices,
        private Authors $authors,
        private GradeHistory $history,
        private CampusClock $clock,
    ) {}

    public function handle(GradeCategory|GradeItem $part, ReleaseFormData $form, ?int $actorId): void
    {
        $courseId = $part->course_id;

        $this->gradebooks->edit($courseId, function () use ($courseId, $part, $form, $actorId): void {
            $before = $this->outlines->read($this->gradebooks->open($courseId));
            $own = $part instanceof GradeItem ? $before->items[$part->id] ?? null : $before->categories[$part->id] ?? null;

            if ($own === null) {
                return;
            }

            // A time that has passed means now.
            $wanted = $this->clock->read($form->releaseAt);
            $isPlanned = $form->state === ReleaseState::Scheduled && $wanted?->isFuture() === true;
            $state = $form->state === ReleaseState::Hidden || $isPlanned ? $form->state : ReleaseState::Released;
            $at = $isPlanned ? $wanted : null;
            $author = $this->authors->of($courseId, $actorId, $actorId === null ? 'schedule' : 'gradebook');
            $plan = $this->plan->of($before, $own, $state);

            foreach ($plan['hide'] as $other) {
                $this->set($other, ReleaseState::Hidden, null, $author);
            }

            foreach ([...$plan['open'], ...$plan['change']] as $changed) {
                $this->set($changed, $state, $at, $author);
            }

            $after = $this->outlines->read($before->gradebook);
            $this->notices->columns(array_values(array_diff_key(array_intersect_key($after->items, $after->shown), $before->shown)));
        });
    }

    private function set(GradeCategory|GradeItem $part, ReleaseState $state, ?CarbonImmutable $at, Author $author): void
    {
        if ($part->release_state === $state && $part->release_at?->getTimestamp() === $at?->getTimestamp()) {
            return;
        }

        $part->update(['release_state' => $state, 'release_at' => $at]);
        $this->history->write($author, match ($state) {
            ReleaseState::Hidden => GradeEventType::Hidden,
            ReleaseState::Scheduled => GradeEventType::Scheduled,
            ReleaseState::Released => GradeEventType::Released,
        }, $part->course_id, $part instanceof GradeItem ? $part->id : null, new: [
            ...($part instanceof GradeItem ? [] : ['category_id' => $part->id]),
            ...($at instanceof CarbonImmutable ? ['release_at' => $at->toIso8601ZuluString()] : []),
        ] ?: null);
    }
}
