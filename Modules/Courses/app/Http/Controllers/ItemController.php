<?php

declare(strict_types=1);

namespace Modules\Courses\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Courses\Actions\DeleteItem;
use Modules\Courses\Actions\DuplicateItem;
use Modules\Courses\Actions\MoveItem;
use Modules\Courses\Actions\PurgeItems;
use Modules\Courses\Actions\RestoreItem;
use Modules\Courses\Actions\SetItemVisible;
use Modules\Courses\Data\ItemPlaceData;
use Modules\Courses\Services\ActivityTypes;
use Modules\Courses\Services\EditableContent;
use Modules\Users\Contracts\CurrentUser;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * What a teacher can do with an item of any type on the course page.
 */
final readonly class ItemController
{
    public function __construct(
        private CurrentUser $user,
        private EditableContent $content,
    ) {}

    /**
     * The form belongs to the module of the type.
     */
    public function create(int $section, string $type, ActivityTypes $types): RedirectResponse
    {
        $this->content->section($section);
        $chosen = $types->all()[$type] ?? throw new NotFoundHttpException;

        return redirect()->to($chosen->createUrl($section));
    }

    public function show(int $item, Request $request, SetItemVisible $setVisible): RedirectResponse
    {
        $setVisible->handle($this->content->item($item), $request->boolean('visible'));

        return back();
    }

    public function move(int $item, ItemPlaceData $place, MoveItem $moveItem): RedirectResponse
    {
        $moveItem->handle($this->content->item($item), $place);

        return back();
    }

    public function duplicate(int $item, DuplicateItem $duplicateItem): RedirectResponse
    {
        $duplicateItem->handle($this->content->item($item), $this->user->id());
        Inertia::flash('toast', __('courses.duplicated'));

        return back();
    }

    public function destroy(int $item, DeleteItem $deleteItem): RedirectResponse
    {
        $deleteItem->handle($this->content->item($item), $this->user->id());
        Inertia::flash('toast', __('courses.moved_to_bin'));

        return back();
    }

    public function restore(int $item, RestoreItem $restoreItem): RedirectResponse
    {
        $restoreItem->handle($this->content->item($item, deleted: true));
        Inertia::flash('toast', __('courses.restored'));

        return back();
    }

    public function purge(int $item, PurgeItems $purgeItems): RedirectResponse
    {
        $purgeItems->handle([$this->content->item($item, deleted: true)]);
        Inertia::flash('toast', __('courses.deleted_plain'));

        return back();
    }
}
