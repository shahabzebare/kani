<?php

declare(strict_types=1);

namespace Modules\Notifications\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Notifications\Actions\AddPushDevice;
use Modules\Notifications\Actions\SendTestPush;
use Modules\Notifications\Data\PushDeviceData;
use Modules\Notifications\Models\PushSubscription;
use Modules\Users\Contracts\CurrentUser;

final readonly class PushDeviceController
{
    public function __construct(private CurrentUser $me) {}

    public function store(Request $request, PushDeviceData $data, AddPushDevice $add, SendTestPush $test): RedirectResponse
    {
        return $this->say($test->handle($add->handle($this->me->id(), $data, (string) $request->userAgent())));
    }

    public function test(int $device, SendTestPush $test): RedirectResponse
    {
        return $this->say($test->handle(PushSubscription::query()->of($this->me->id())->findOrFail($device)));
    }

    public function destroy(int $device): RedirectResponse
    {
        PushSubscription::query()->of($this->me->id())->whereKey($device)->delete();

        return back();
    }

    private function say(bool $isSent): RedirectResponse
    {
        Inertia::flash('toast', __($isSent ? 'notifications.push.test_sent' : 'notifications.push.test_failed'));

        return back();
    }
}
