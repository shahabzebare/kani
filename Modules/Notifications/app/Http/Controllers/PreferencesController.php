<?php

declare(strict_types=1);

namespace Modules\Notifications\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as PlainResponse;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Notifications\Actions\MuteCourse;
use Modules\Notifications\Actions\SavePreference;
use Modules\Notifications\Data\NotificationTypeData;
use Modules\Notifications\Data\PauseData;
use Modules\Notifications\Data\PreferenceChangeData;
use Modules\Notifications\Data\TimingData;
use Modules\Notifications\Enums\Category;
use Modules\Notifications\Enums\Channel;
use Modules\Notifications\Models\NotificationSettings;
use Modules\Notifications\Services\Catalogue;
use Modules\Notifications\Services\PreferencesPage;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class PreferencesController
{
    public function __construct(private CurrentUser $me) {}

    public function show(PreferencesPage $page): Response
    {
        return Inertia::render('Notifications::Settings', [
            ...$page->of($this->me->id(), $this->me->can(Ability::ManageSettings)),
            'urls' => [
                'preferences' => route('notifications.preferences', absolute: false),
                'timing' => route('notifications.timing', absolute: false),
                'pause' => route('notifications.pause', absolute: false),
                'devices' => route('notifications.devices.store', absolute: false),
                'whatsApp' => route('notifications.whatsapp.store', absolute: false),
            ],
        ]);
    }

    public function update(PreferenceChangeData $change, SavePreference $save): RedirectResponse
    {
        $save->handle($this->me->id(), $change->types, $change->channel, $change->enabled);

        return back();
    }

    public function timing(TimingData $timing): RedirectResponse
    {
        NotificationSettings::query()->change($this->me->id(), [
            'email_digest' => $timing->dailySummary ? 'daily' : 'off',
            'digest_hour' => $timing->summaryHour,
            'quiet_hours_enabled' => $timing->quietHours,
            ...$timing->quietHours ? ['quiet_from' => $timing->quietFrom, 'quiet_to' => $timing->quietTo] : [],
        ]);

        Inertia::flash('toast', __('notifications.saved'));

        return back();
    }

    public function pause(PauseData $pause): RedirectResponse
    {
        NotificationSettings::query()->change($this->me->id(), ['paused_until' => $pause->days === null ? null : now()->addDays($pause->days)]);

        return back();
    }

    public function mute(int $course, MuteCourse $mute): RedirectResponse
    {
        $mute->handle($this->me->id(), $course, true);
        Inertia::flash('toast', __('notifications.course_muted'));

        return back();
    }

    public function unmute(int $course, MuteCourse $mute): RedirectResponse
    {
        $mute->handle($this->me->id(), $course, false);
        Inertia::flash('toast', __('notifications.course_unmuted'));

        return back();
    }

    /**
     * The "unsubscribe" button of mail programs. They send this without anybody being signed in, and the signature in
     * the address says that it came from an email of ours.
     */
    public function unsubscribe(Request $request, Catalogue $catalogue, SavePreference $save): PlainResponse
    {
        $category = Category::tryFrom($request->string('category')->toString());
        $types = array_filter($catalogue->all(), fn (NotificationTypeData $type): bool => $type->category === $category);

        $save->handle($request->integer('user'), array_keys($types), Channel::Email, false);

        return response()->noContent();
    }
}
