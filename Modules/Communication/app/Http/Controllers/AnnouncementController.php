<?php

declare(strict_types=1);

namespace Modules\Communication\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Communication\Actions\DeleteAnnouncement;
use Modules\Communication\Actions\MarkAnnouncementRead;
use Modules\Communication\Actions\SaveAnnouncement;
use Modules\Communication\Data\AnnouncementFormData;
use Modules\Communication\Models\Announcement;
use Modules\Communication\Models\AnnouncementRead;
use Modules\Communication\Services\AnnouncementAccess;
use Modules\Communication\Services\AnnouncementFeed;
use Modules\Communication\Services\AnnouncementFiles;
use Modules\Communication\Services\AnnouncementForm;
use Modules\Communication\Services\AnnouncementPlace;
use Modules\Communication\Services\DescribeAnnouncements;
use Modules\Communication\Services\OpenAnnouncement;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\PageLinksData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * One announcement of any kind, and those for units and the university. CourseAnnouncementController lists and adds the
 * ones of a course.
 */
final readonly class AnnouncementController
{
    public function __construct(
        private AnnouncementAccess $access,
        private CurrentUser $user,
    ) {}

    public function index(Request $request, AnnouncementFeed $feed): Response
    {
        $page = max(1, $request->integer('page', 1));
        $shown = $feed->page($this->user->id(), $page);

        return Inertia::render('Communication::Announcements', [
            'announcements' => $shown['rows'],
            'pages' => new PageLinksData($page, AnnouncementFeed::PER_PAGE, $shown['total']),
            'notPublished' => $feed->notPublished($this->user->id()),
            'createUrl' => $this->user->reach(Ability::BroadcastAnnouncements)->isNowhere() ? null : route('announcements.create', [], false),
        ]);
    }

    public function show(int $announcement, Request $request, AnnouncementFiles $files, CourseHeader $header, DescribeAnnouncements $describe, MarkAnnouncementRead $markRead): Response
    {
        $open = $this->open($announcement);

        // A page that is only loaded ahead hasn't been read.
        if (! $request->prefetch()) {
            $markRead->handle($open->announcement, $this->user->id());
        }

        return Inertia::render('Communication::Announcement', [
            'course' => $open->course instanceof CourseAccessData ? $header->of($open->course) : null,
            'announcement' => $describe->of(collect([$open->announcement]))[0],
            'body' => $open->announcement->body_html,
            'files' => $files->of($announcement),
            'pinnedUntil' => $open->announcement->isPinned() ? $open->announcement->pinned_until : null,
            // Null for readers.
            'manage' => $open->canEdit ? [
                'editUrl' => route('announcements.edit', $announcement, false),
                'action' => route('announcements.destroy', $announcement, false),
                'readBy' => AnnouncementRead::query()->where('announcement_id', $announcement)->count(),
            ] : null,
        ]);
    }

    public function create(AnnouncementForm $form): Response
    {
        abort_if($this->user->reach(Ability::BroadcastAnnouncements)->isNowhere(), 403);

        return Inertia::render('Communication::AnnouncementForm', $form->forNew(null));
    }

    public function store(AnnouncementFormData $form, SaveAnnouncement $save): RedirectResponse
    {
        return $this->saved($save->handle($form, $this->user->id(), $this->place($form)));
    }

    public function edit(int $announcement, AnnouncementForm $form): Response
    {
        return Inertia::render('Communication::AnnouncementForm', $form->forExisting($this->openToEdit($announcement)));
    }

    public function update(int $announcement, AnnouncementFormData $form, SaveAnnouncement $save): RedirectResponse
    {
        $course = $this->openToEdit($announcement)->course;
        $place = $course instanceof CourseAccessData
            ? AnnouncementPlace::course($course->courseId, $course->can(Ability::EditCourseSettings))
            : $this->place($form);

        return $this->saved($save->handle($form, $this->user->id(), $place, $announcement));
    }

    public function destroy(int $announcement, DeleteAnnouncement $delete): RedirectResponse
    {
        $course = $this->openToEdit($announcement)->course;
        $delete->handle($announcement, $this->user->id());
        Inertia::flash('toast', __('announcements.deleted'));

        return $course instanceof CourseAccessData ? to_route('courses.announcements.index', $course->courseId) : to_route('announcements.index');
    }

    private function open(int $id): OpenAnnouncement
    {
        return $this->access->open($id, $this->user->id()) ?? throw new NotFoundHttpException;
    }

    private function openToEdit(int $id): OpenAnnouncement
    {
        $open = $this->open($id);
        abort_unless($open->canEdit, 403);

        return $open;
    }

    /**
     * The unit that was chosen, after checking that this person may announce there.
     */
    private function place(AnnouncementFormData $form): AnnouncementPlace
    {
        $unitId = $form->orgUnitId ?? 0;
        $unit = resolve(OrgUnitDirectory::class)->findMany([$unitId])[$unitId] ?? null;
        abort_if($unit === null, 422);
        $this->user->authorize(Ability::BroadcastAnnouncements, $unitId);

        return $unit->depth === 0 ? AnnouncementPlace::site() : AnnouncementPlace::orgUnit($unitId);
    }

    private function saved(Announcement $announcement): RedirectResponse
    {
        Inertia::flash('toast', __("announcements.saved.{$announcement->status->value}"));

        return to_route('announcements.show', $announcement->id);
    }
}
