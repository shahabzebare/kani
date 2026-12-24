<?php

declare(strict_types=1);

namespace Modules\Notifications\Actions;

use Illuminate\Support\Str;
use Modules\Notifications\Data\PushDeviceData;
use Modules\Notifications\Models\PushSubscription;
use Modules\Users\Contracts\DeviceNames;

final readonly class AddPushDevice
{
    public function __construct(private DeviceNames $names) {}

    /**
     * A browser has one address for everybody who uses it, so it belongs to the person who turned push on last.
     */
    public function handle(int $userId, PushDeviceData $device, string $userAgent): PushSubscription
    {
        return PushSubscription::query()->updateOrCreate(['endpoint' => $device->endpoint], [
            'user_id' => $userId,
            'p256dh' => mb_rtrim($device->p256dh, '='),
            'auth' => mb_rtrim($device->auth, '='),
            'device_label' => Str::limit($this->names->of($userAgent) ?? '', 77),
            'user_agent' => Str::limit($userAgent, 500),
        ]);
    }
}
