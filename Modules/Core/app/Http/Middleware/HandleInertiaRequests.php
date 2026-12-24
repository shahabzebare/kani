<?php

declare(strict_types=1);

namespace Modules\Core\Http\Middleware;

use Illuminate\Container\Attributes\Tag;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Modules\Core\Actions\BuildNavigation;
use Modules\Core\Actions\ResolveAppearance;
use Modules\Core\Contracts\SharesPageProps;
use Modules\Core\Data\UniversityData;

final class HandleInertiaRequests extends Middleware
{
    /**
     * @param  iterable<SharesPageProps>  $modules
     */
    public function __construct(
        private readonly ResolveAppearance $resolveAppearance,
        private readonly BuildNavigation $buildNavigation,
        #[Tag(SharesPageProps::class)] private readonly iterable $modules,
    ) {}

    /**
     * The props every page gets. A module replaces a default by sharing the same key through SharesPageProps.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $props = [
            ...parent::share($request),
            'locale' => app()->getLocale(),
            'timeZone' => config()->string('kani.time_zone'),
            'timeZoneLabel' => null,
            'appearance' => $this->resolveAppearance->handle($request)->toArray(),
            'university' => new UniversityData(config()->string('kani.university.name'), null)->toArray(),
            'user' => null,
            'navigation' => fn (): array => $this->buildNavigation->handle($request)->toArray(),
            'unreadNotifications' => 0,
            'notificationsUrl' => null,
            'unreadUrl' => null,
        ];

        foreach ($this->modules as $module) {
            $props = [...$props, ...$module->pageProps($request)];
        }

        return $props;
    }
}
