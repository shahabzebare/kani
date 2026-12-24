<?php

declare(strict_types=1);

namespace Modules\Notifications\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Notifications\Actions\RetryFailed;
use Modules\Notifications\Data\DeliveryFilterData;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Services\DeliveryLog;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * Answers "I never got the message".
 */
final readonly class DeliveryLogController
{
    public function __construct(private CurrentUser $me) {}

    public function index(DeliveryFilterData $filter, DeliveryLog $log): Response
    {
        $this->me->authorize(Ability::ManageSettings);

        return Inertia::render('Notifications::Admin/Log', [
            ...$log->page($filter),
            'filter' => ['search' => $filter->search, 'channel' => $filter->channel, 'status' => $filter->status, 'before' => $filter->before],
            'logUrl' => route('admin.notifications.log', absolute: false),
            'rulesUrl' => route('admin.notifications.index', absolute: false),
        ]);
    }

    public function retry(Channel $channel, RetryFailed $retry): RedirectResponse
    {
        $this->me->authorize(Ability::ManageSettings);
        Inertia::flash('toast', __('notifications.log.retried', ['count' => (string) $retry->handle($channel)]));

        return back();
    }
}
