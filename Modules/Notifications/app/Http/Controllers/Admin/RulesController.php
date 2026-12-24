<?php

declare(strict_types=1);

namespace Modules\Notifications\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Notifications\Actions\SaveRule;
use Modules\Notifications\Data\RuleChangeData;
use Modules\Notifications\Data\TypeSwitchData;
use Modules\Notifications\Services\RulesPage;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class RulesController
{
    public function __construct(private CurrentUser $me) {}

    public function index(RulesPage $page): Response
    {
        $this->me->authorize(Ability::ManageSettings);

        return Inertia::render('Notifications::Admin/Rules', [
            ...$page->data(),
            'rulesUrl' => route('admin.notifications.rules', absolute: false),
            'typesUrl' => route('admin.notifications.types', absolute: false),
            'logUrl' => route('admin.notifications.log', absolute: false),
        ]);
    }

    public function update(RuleChangeData $change, SaveRule $save): RedirectResponse
    {
        $this->me->authorize(Ability::ManageSettings);
        $save->handle($change->type, $change->channel, $change->rule, $this->me->id());

        return back();
    }

    public function switch(TypeSwitchData $change): RedirectResponse
    {
        $this->me->authorize(Ability::ManageSettings);
        DB::table('notification_types')->where('key', $change->type)->update(['enabled' => $change->enabled, 'updated_at' => now()]);

        return back();
    }
}
