<?php

declare(strict_types=1);

namespace Modules\Users\Services;

use Illuminate\Http\Request;
use Modules\Core\Contracts\SharesPageProps;
use Modules\Core\Data\CurrentUserData;
use Modules\Users\Models\User;

final readonly class ShareCurrentUser implements SharesPageProps
{
    public function __construct(private FormatUserName $formatName) {}

    public function pageProps(Request $request): array
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return [];
        }

        return [
            'user' => new CurrentUserData(
                name: $this->formatName->full($user),
                givenName: $this->formatName->given($user),
                initials: $this->formatName->initials($user),
                profileUrl: route('profile'),
                settingsUrl: route('settings'),
                logoutUrl: route('logout'),
            )->toArray(),
            ...$this->timeZone($user->timezone),
        ];
    }

    /**
     * Names the zone beside every time, but only when it isn't the one everybody around expects.
     *
     * @return array<string, string>
     */
    private function timeZone(?string $own): array
    {
        if ($own === null || $own === config()->string('kani.time_zone')) {
            return [];
        }

        return ['timeZone' => $own, 'timeZoneLabel' => str_replace('_', ' ', basename($own))];
    }
}
