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
                initials: $this->formatName->initials($user),
                profileUrl: null,
                settingsUrl: null,
                logoutUrl: null,
            )->toArray(),
        ];
    }
}
