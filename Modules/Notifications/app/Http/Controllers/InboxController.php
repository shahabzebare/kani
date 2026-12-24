<?php

declare(strict_types=1);

namespace Modules\Notifications\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Notifications\Data\InboxFilterData;
use Modules\Notifications\Models\Notification;
use Modules\Notifications\Services\Inbox;
use Modules\Users\Contracts\CurrentUser;

final readonly class InboxController
{
    public function __construct(private CurrentUser $me) {}

    public function index(InboxFilterData $filter, Inbox $inbox): Response
    {
        $page = $inbox->page($this->me->id(), $filter);

        return Inertia::render('Notifications::Index', [
            'rows' => $page['rows'],
            'filter' => ['unread' => $filter->unread, 'before' => $filter->before],
            'next' => $page['next'],
            'indexUrl' => route('notifications.index', absolute: false),
            'readUrl' => route('notifications.read', absolute: false),
            'settingsUrl' => route('notifications.settings', absolute: false),
        ]);
    }

    /**
     * Every open page asks for this once a minute, so it is one small query and no page.
     */
    public function unread(): JsonResponse
    {
        return new JsonResponse(['unread' => Notification::query()->of($this->me->id())->unread()->count()])
            ->header('Cache-Control', 'no-store');
    }

    /**
     * Where the links in the list, in emails, on lock screens and in WhatsApp lead.
     */
    public function open(int $notification): RedirectResponse
    {
        $found = Notification::query()->of($this->me->id())->findOrFail($notification);

        Notification::query()->whereKey($found->id)->unread()->update(['read_at' => now()]);

        return Route::has($found->link_route) ? to_route($found->link_route, $found->link_params) : to_route('notifications.index');
    }

    public function readAll(): RedirectResponse
    {
        Notification::query()->of($this->me->id())->unread()->update(['read_at' => now()]);

        return back();
    }
}
