<?php

declare(strict_types=1);

namespace Modules\Grades\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Grades\Contracts\ActivityColumns;
use Modules\Grades\Contracts\ActivityMarks;
use Modules\Grades\Services\EloquentActivityColumns;
use Modules\Grades\Services\EloquentActivityMarks;

final class GradesServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ActivityColumns::class => EloquentActivityColumns::class,
        ActivityMarks::class => EloquentActivityMarks::class,
    ];
}
