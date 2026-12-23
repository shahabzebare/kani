<?php

declare(strict_types=1);

namespace Modules\Quizzes\Providers;

use Illuminate\Support\ServiceProvider;

final class QuizzesServiceProvider extends ServiceProvider
{
    /**
     * The contracts of this module and the classes behind them.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [];
}
