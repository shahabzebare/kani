<?php

declare(strict_types=1);

namespace Modules\Sis\Services;

use Illuminate\Http\Request;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Data\NavigationData;
use Modules\Core\Data\NavItemData;
use Modules\Core\Data\NavSectionData;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Enums\Ability;

final readonly class SisNavigation implements ProvidesNavigation
{
    public function __construct(private CurrentUser $me) {}

    public function navigation(Request $request): NavigationData
    {
        if ($request->user() === null) {
            return new NavigationData;
        }

        $items = [];

        if (! $this->me->reach(Ability::ManageUsers)->isNowhere()) {
            $items[] = new NavItemData('user-uploads', __('sis.upload.title'), route('sis.uploads.index', absolute: false), 'upload');
        }

        if ($this->me->can(Ability::ManageSis)) {
            $items[] = new NavItemData('sis', __('sis.title'), route('sis.index', absolute: false), 'download');
        }

        return new NavigationData(sections: $items === [] ? [] : [new NavSectionData('admin', __('sis.nav.admin'), $items)]);
    }
}
