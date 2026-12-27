<?php

declare(strict_types=1);

namespace Modules\Core\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\FileViewFinder;
use Inertia\ExceptionResponse;
use Inertia\Inertia;
use Modules\Core\Contracts\ProvidesNavigation;
use Modules\Core\Contracts\RichText;
use Modules\Core\Contracts\SearchText;
use Modules\Core\Contracts\TextEncodings;
use Modules\Core\Contracts\VersionedCache;
use Modules\Core\Services\Encodings;
use Modules\Core\Services\FoldedSearchText;
use Modules\Core\Services\HomeNavigation;
use Modules\Core\Services\RepositoryVersionedCache;
use Modules\Core\Services\SanitisedRichText;
use Modules\Core\Services\ShowErrorPage;
use Nwidart\Modules\Facades\Module;

final class CoreServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        RichText::class => SanitisedRichText::class,
        TextEncodings::class => Encodings::class,
        SearchText::class => FoldedSearchText::class,
        VersionedCache::class => RepositoryVersionedCache::class,
    ];

    public function register(): void
    {
        $this->app->tag(HomeNavigation::class, ProvidesNavigation::class);
    }

    public function boot(): void
    {
        $this->findModulePages();
        $this->findModuleTexts();

        // Enough for somebody who types without a break.
        RateLimiter::for('search', fn (): Limit => Limit::perMinute(120)->by((string) Auth::id()));

        Inertia::handleExceptionsUsing(
            fn (ExceptionResponse $error): ?ExceptionResponse => $this->app->make(ShowErrorPage::class)($error),
        );
    }

    /**
     * Lets __('courses.title') find Modules/Courses/lang/{locale}.json, the file the browser reads too.
     */
    private function findModuleTexts(): void
    {
        foreach (Module::allEnabled() as $module) {
            $this->loadJsonTranslationsFrom($module->getExtraPath('lang'));
        }
    }

    /**
     * Lets Inertia find "Courses::Index" at Modules/Courses/resources/js/pages/Index.tsx.
     */
    private function findModulePages(): void
    {
        $this->callAfterResolving('inertia.view-finder', function (FileViewFinder $finder): void {
            foreach (Module::allEnabled() as $module) {
                $finder->addNamespace($module->getName(), $module->getExtraPath('resources/js/pages'));
            }
        });
    }
}
