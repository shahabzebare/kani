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
        if ($request->user() === null || ! $this->me->can(Ability::ManageSis)) {
            return new NavigationData;
        }

        return new NavigationData(sections: [
            new NavSectionData('admin', __('sis.nav.admin'), [
                new NavItemData('sis', __('sis.title'), route('sis.index', absolute: false), 'download'),
            ]),
        ]);
    }
}
