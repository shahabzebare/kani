<?php

declare(strict_types=1);

namespace Modules\Notifications\Services;

use Illuminate\Http\Request;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Contracts\SharesPageProps;
use Modules\Core\Data\NavigationData;
use Modules\Core\Data\NavItemData;
use Modules\Core\Data\NavSectionData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

/**
 * The bell on every page, and the entry in the administration area. The page itself asks for the number of unread
 * notifications, so that no visit waits for it.
 */
final readonly class NotificationLinks implements ProvidesNavigation, SharesPageProps
{
    public function __construct(private CurrentUser $me) {}

    public function pageProps(Request $request): array
    {
        return $request->user() === null ? [] : [
            'notificationsUrl' => route('notifications.index', absolute: false),
            'unreadUrl' => route('notifications.unread', absolute: false),
        ];
    }

    public function navigation(Request $request): NavigationData
    {
        if ($request->user() === null || ! $this->me->can(Ability::ManageSettings)) {
            return new NavigationData;
        }

        $item = new NavItemData('notifications', __('notifications.nav.rules'), route('admin.notifications.index', absolute: false), 'bell');

        return new NavigationData(sections: [new NavSectionData('admin', __('notifications.nav.admin'), [$item])]);
    }
}
