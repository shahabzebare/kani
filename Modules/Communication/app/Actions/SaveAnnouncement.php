<?php

declare(strict_types=1);

namespace Modules\Communication\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Communication\Data\AnnouncementFormData;
use Modules\Communication\Enums\AnnouncementStatus;
use Modules\Communication\Enums\Audience;
use Modules\Communication\Enums\PublishMode;
use Modules\Communication\Models\Announcement;
use Modules\Communication\Models\AnnouncementRevision;
use Modules\Communication\Services\AnnouncementFiles;
use Modules\Communication\Services\AnnouncementPlace;
use Modules\Communication\Services\CampusClock;
use Modules\Communication\Services\WrittenText;
use Modules\Courses\Contracts\CourseGroups;
use Modules\Courses\Data\CourseGroupData;

final readonly class SaveAnnouncement
{
    public function __construct(
        private AnnouncementFiles $files,
        private CampusClock $clock,
        private CourseGroups $groups,
        private WrittenText $text,
    ) {}

    /**
     * Writes a new announcement, or changes $id.
     *
     * @throws ValidationException
     */
    public function handle(AnnouncementFormData $form, int $userId, AnnouncementPlace $place, ?int $id = null): Announcement
    {
        $content = ['title' => $form->title, ...$this->text->read($form->body), 'pinned_until' => $this->clock->endOf($form->pinnedUntil)];

        return DB::transaction(function () use ($form, $userId, $place, $id, $content): Announcement {
            // Locked, because the scheduler may publish it at this moment.
            $announcement = $id === null ? new Announcement(['author_id' => $userId]) : Announcement::query()->lockForUpdate()->findOrFail($id);

            if ($announcement->exists && $announcement->isPublished()) {
                $this->correct($announcement, $content, $userId);
            } else {
                $announcement->fill([...$content, ...$this->settings($form, $place, $id)])->save();
            }

            $this->files->sync($announcement->id, $form->fileIds, $userId);

            return $announcement;
        });
    }

    /**
     * @param  array{title: string, body_html: string, body_text: string, pinned_until: CarbonImmutable|null}  $content
     */
    private function correct(Announcement $announcement, array $content, int $userId): void
    {
        $changesText = $announcement->title !== $content['title'] || $announcement->body_html !== $content['body_html'];

        if ($changesText) {
            AnnouncementRevision::query()->create([
                'announcement_id' => $announcement->id,
                'title' => $announcement->title,
                'body_html' => $announcement->body_html,
                'edited_by' => $userId,
            ]);
        }

        $announcement->update([...$content, ...($changesText ? ['edited_at' => now()] : [])]);
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(AnnouncementFormData $form, AnnouncementPlace $place, ?int $id): array
    {
        $now = now()->toImmutable();
        $publishAt = $form->publish === PublishMode::Later ? $this->clock->read($form->publishAt) : null;

        throw_if($publishAt?->lessThanOrEqualTo($now) === true, ValidationException::withMessages(['publishAt' => __('announcements.form.in_the_past')]));
        throw_if($form->isUrgent && ! $place->allowsUrgent, ValidationException::withMessages(['isUrgent' => __('announcements.form.urgent_teachers')]));

        if ($form->isUrgent && $form->publish !== PublishMode::Draft && $place->courseId !== null) {
            $this->assertUrgentLeft($place->courseId, $id, $now);
        }

        return [
            'scope' => $place->scope,
            'course_id' => $place->courseId,
            'org_unit_id' => $place->orgUnitId,
            'audience' => $form->audience,
            'group_id' => $this->groupId($form, $place),
            'is_urgent' => $form->isUrgent,
            'publish_at' => $publishAt,
            ...match ($form->publish) {
                PublishMode::Draft => ['status' => AnnouncementStatus::Draft],
                PublishMode::Later => ['status' => AnnouncementStatus::Scheduled],
                PublishMode::Now => [
                    'status' => AnnouncementStatus::Published,
                    'published_at' => $now,
                    // A short wait leaves time to correct a mistake. Urgent news doesn't wait.
                    'notify_at' => $form->isUrgent ? $now : $now->addMinutes(config()->integer('communication.notify_after_minutes')),
                ],
            },
        ];
    }

    /**
     * @throws ValidationException when the course has no such group
     */
    private function groupId(AnnouncementFormData $form, AnnouncementPlace $place): ?int
    {
        if ($form->audience !== Audience::Group) {
            return null;
        }

        $groups = $place->courseId === null ? [] : $this->groups->of($place->courseId);

        return array_find($groups, fn (CourseGroupData $group): bool => $group->id === $form->groupId)->id
            ?? throw ValidationException::withMessages(['groupId' => __('announcements.form.group_gone')]);
    }

    private function assertUrgentLeft(int $courseId, ?int $id, CarbonImmutable $now): void
    {
        $limit = config()->integer('communication.urgent_per_week');
        $used = Announcement::query()->notDeleted()->inCourse($courseId)
            ->where('is_urgent', true)
            ->whereKeyNot($id)
            ->whereRaw('coalesce(published_at, publish_at) > ?', [$now->subWeek()])
            ->count();

        throw_if($used >= $limit, ValidationException::withMessages(['isUrgent' => __('announcements.form.urgent_limit', ['limit' => (string) $limit])]));
    }
}
