<?php

declare(strict_types=1);

namespace Modules\Users\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Core\Contracts\SharesPageProps;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Services\CachedOrgUnitDirectory;
use Modules\Users\Services\EloquentUserDirectory;
use Modules\Users\Services\RoleBasedStaffAccess;
use Modules\Users\Services\SessionCurrentUser;
use Modules\Users\Services\ShareCurrentUser;

final class UsersServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        CurrentUser::class => SessionCurrentUser::class,
        OrgUnitDirectory::class => CachedOrgUnitDirectory::class,
        StaffAccess::class => RoleBasedStaffAccess::class,
        UserDirectory::class => EloquentUserDirectory::class,
    ];

    public function register(): void
    {
        $this->app->tag(ShareCurrentUser::class, SharesPageProps::class);
    }
}
