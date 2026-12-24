<?php

declare(strict_types=1);

namespace Modules\Communication\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Communication\Actions\SaveAnnouncement;
use Modules\Communication\Data\AnnouncementFormData;
use Modules\Communication\Services\AnnouncementForm;
use Modules\Communication\Services\AnnouncementPlace;
use Modules\Communication\Services\CourseAnnouncements;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\PageLinksData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class CourseAnnouncementController
{
    public function __construct(
        private CurrentUser $user,
        private CourseAccess $access,
    ) {}

    public function index(int $course, Request $request, CourseAnnouncements $announcements, CourseHeader $header): Response
    {
        $found = $this->open($course);
        $page = max(1, $request->integer('page', 1));
        $shown = $announcements->page($found, $this->user->id(), $page);

        return Inertia::render('Communication::CourseAnnouncements', [
            'course' => $header->of($found),
            'announcements' => $shown['rows'],
            'pages' => new PageLinksData($page, CourseAnnouncements::PER_PAGE, $shown['total']),
            'notPublished' => $announcements->notPublished($found, $this->user->id()),
            'createUrl' => $found->can(Ability::PostAnnouncements) ? route('courses.announcements.create', $course, false) : null,
        ]);
    }

    public function create(int $course, AnnouncementForm $form): Response
    {
        return Inertia::render('Communication::AnnouncementForm', $form->forNew($this->openToPost($course)));
    }

    public function store(int $course, AnnouncementFormData $form, SaveAnnouncement $save): RedirectResponse
    {
        $place = AnnouncementPlace::course($course, $this->openToPost($course)->can(Ability::EditCourseSettings));
        $announcement = $save->handle($form, $this->user->id(), $place);
        Inertia::flash('toast', __("announcements.saved.{$announcement->status->value}"));

        return to_route('announcements.show', $announcement->id);
    }

    private function open(int $course): CourseAccessData
    {
        return $this->access->course($course, $this->user->id()) ?? throw new NotFoundHttpException;
    }

    private function openToPost(int $course): CourseAccessData
    {
        $found = $this->open($course);
        $found->authorize(Ability::PostAnnouncements);

        return $found;
    }
}
