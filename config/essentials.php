<?php

declare(strict_types=1);

use NunoMaduro\Essentials\Configurables\AggressivePrefetching;
use NunoMaduro\Essentials\Configurables\Unguard;

/*
 * Every Essentials setting not listed here keeps its default, which is on: strict models, immutable dates, automatic
 * eager loading, HTTPS in production, no destructive commands in production, no stray HTTP requests in tests.
 */
return [
    // Would download every page of every module on the first visit. Links prefetch the page they lead to instead.
    AggressivePrefetching::class => false,

    // Input reaches a model only through validated Data objects, so mass-assignment lists would be a second copy.
    Unguard::class => true,
];
