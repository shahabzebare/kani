<?php

declare(strict_types=1);

use NunoMaduro\Essentials\Configurables\AggressivePrefetching;
use NunoMaduro\Essentials\Configurables\ForceScheme;
use NunoMaduro\Essentials\Configurables\Unguard;

/*
 * Every Essentials setting not listed here keeps its default, which is on: strict models, immutable dates, automatic
 * eager loading, no destructive commands in production, no stray HTTP requests in tests.
 */
return [
    // Would download every page of every module on the first visit. Links prefetch the page they lead to instead.
    AggressivePrefetching::class => false,

    // Also right behind a proxy that ends TLS, and leaves an installation without HTTPS working.
    ForceScheme::class => str_starts_with((string) env('APP_URL'), 'https://'),

    // Input reaches a model only through validated Data objects, so mass-assignment lists would be a second copy.
    Unguard::class => true,
];
