<?php

declare(strict_types=1);

namespace Modules\Users\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Session\Session;
use Illuminate\Session\SessionManager;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Contracts\KeepsInterfacePreferences;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Contracts\ProvidesSearchResults;
use Modules\Core\Contracts\SharesPageProps;
use Modules\Users\Console\PruneCommand;
use Modules\Users\Console\SetupCommand;
use Modules\Users\Contracts\CurrentUser;
use Modules\Users\Contracts\DeviceNames;
use Modules\Users\Contracts\OrgUnitDirectory;
use Modules\Users\Contracts\StaffAccess;
use Modules\Users\Contracts\SyncsAccounts;
use Modules\Users\Contracts\SyncsOrgUnits;
use Modules\Users\Contracts\UploadsAccounts;
use Modules\Users\Contracts\UserContacts;
use Modules\Users\Contracts\UserDirectory;
use Modules\Users\Services\AccountPreferences;
use Modules\Users\Services\AccountSearch;
use Modules\Users\Services\CachedOrgUnitDirectory;
use Modules\Users\Services\DescribeDevice;
use Modules\Users\Services\EloquentUserContacts;
use Modules\Users\Services\EloquentUserDirectory;
use Modules\Users\Services\RevocableSessionHandler;
use Modules\Users\Services\RoleBasedStaffAccess;
use Modules\Users\Services\SessionCurrentUser;
use Modules\Users\Services\ShareCurrentUser;
use Modules\Users\Services\StudentSystemAccounts;
use Modules\Users\Services\StudentSystemUnits;
use Modules\Users\Services\UploadedAccounts;
use Modules\Users\Services\UsersNavigation;
use UnexpectedValueException;

final class UsersServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        CurrentUser::class => SessionCurrentUser::class,
        DeviceNames::class => DescribeDevice::class,
        OrgUnitDirectory::class => CachedOrgUnitDirectory::class,
        StaffAccess::class => RoleBasedStaffAccess::class,
        SyncsAccounts::class => StudentSystemAccounts::class,
        SyncsOrgUnits::class => StudentSystemUnits::class,
        UploadsAccounts::class => UploadedAccounts::class,
        UserContacts::class => EloquentUserContacts::class,
        UserDirectory::class => EloquentUserDirectory::class,
    ];

    public function register(): void
    {
        $this->app->tag(AccountPreferences::class, KeepsInterfacePreferences::class);
        $this->app->tag(ShareCurrentUser::class, SharesPageProps::class);
        $this->app->tag(UsersNavigation::class, ProvidesNavigation::class);
        $this->app->tag(AccountSearch::class, ProvidesSearchResults::class);

        $this->registerSessions();
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'users');
        $this->commands([SetupCommand::class, PruneCommand::class]);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(PruneCommand::class)->hourly()->onOneServer();
        });
    }

    /**
     * The handler holds no request, so Octane can keep it between requests.
     */
    private function registerSessions(): void
    {
        $this->app->singleton(function (Application $app): RevocableSessionHandler {
            $store = $app->make(SessionManager::class)->driver(config()->string('session.inner_driver'));

            throw_unless($store instanceof Session, UnexpectedValueException::class);

            return new RevocableSessionHandler($store->getHandler());
        });

        $this->callAfterResolving(SessionManager::class, function (SessionManager $sessions, Application $app): void {
            $sessions->extend('revocable', fn (): RevocableSessionHandler => $app->make(RevocableSessionHandler::class));
        });
    }
}
