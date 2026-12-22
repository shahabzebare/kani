<?php

declare(strict_types=1);

namespace Modules\Courses\Providers;

use Illuminate\Support\ServiceProvider;

final class CoursesServiceProvider extends ServiceProvider
{
    /**
     * The contracts of this module and the classes behind them.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [];
}
