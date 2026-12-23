<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Courses\Contracts\CourseAccess;
use Modules\Courses\Contracts\CourseHeader;
use Modules\Courses\Data\ContentItemData;
use Modules\Courses\Data\CourseAccessData;
use Modules\Courses\Data\ItemAccessData;
use Modules\Courses\Enums\CourseMode;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * What the pages and forms of the four built-in types have in common.
 */
final readonly class ItemPages
{
    public function __construct(
        private CurrentUser $user,
        private CourseAccess $access,
        private CourseHeader $header,
    ) {}

    public function open(int $itemId, string $type): ItemAccessData
    {
        $found = $this->access->item($itemId, $this->user->id());

        return $found?->item->type === $type ? $found : throw new NotFoundHttpException;
    }

    public function edit(int $itemId, string $type): ItemAccessData
    {
        $found = $this->open($itemId, $type);
        $found->course->authorize(Ability::EditCourseContent);

        return $found;
    }

    public function addTo(int $sectionId): CourseAccessData
    {
        $course = $this->access->section($sectionId, $this->user->id()) ?? throw new NotFoundHttpException;
        $course->authorize(Ability::EditCourseContent);

        return $course;
    }

    /**
     * @param  array<string, mixed>  $props
     */
    public function page(string $component, ItemAccessData $found, string $editUrl, array $props): Response
    {
        return Inertia::render("Courses::{$component}", [
            'course' => $this->header->of($found->course),
            'item' => $found->item,
            'editUrl' => $found->course->can(Ability::EditCourseContent) ? $editUrl : null,
            ...$props,
        ]);
    }

    /**
     * @param  string  $action  where the form is sent
     * @param  array<string, mixed>  $props
     */
    public function form(string $component, CourseAccessData $course, ?ContentItemData $item, string $action, array $props = []): Response
    {
        return Inertia::render("Courses::{$component}", [
            'course' => $this->header->of($course),
            'item' => $item,
            'action' => $action,
            ...$props,
        ]);
    }

    public function saved(int $courseId): RedirectResponse
    {
        Inertia::flash('toast', __('courses.saved'));

        return to_route('courses.show', ['course' => $courseId, 'mode' => CourseMode::Edit]);
    }
}
