<?php

declare(strict_types=1);

namespace Modules\Questions\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use Modules\Courses\Contracts\ProvidesCourseTabs;
use Modules\Files\Contracts\GrantsFileAccess;
use Modules\Questions\Contracts\QuestionBank;
use Modules\Questions\Contracts\QuestionEngine;
use Modules\Questions\Jobs\RunDeleteOldImports;
use Modules\Questions\Services\EloquentQuestionBank;
use Modules\Questions\Services\QuestionFiles;
use Modules\Questions\Services\QuestionTab;
use Modules\Questions\Services\VersionedQuestionEngine;
use Modules\Questions\Types\Essay;
use Modules\Questions\Types\MultiChoice;
use Modules\Questions\Types\Numerical;
use Modules\Questions\Types\QuestionType;
use Modules\Questions\Types\ShortAnswer;
use Modules\Questions\Types\SingleChoice;
use Modules\Questions\Types\TrueFalse;

final class QuestionsServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        QuestionBank::class => EloquentQuestionBank::class,
        QuestionEngine::class => VersionedQuestionEngine::class,
    ];

    public function register(): void
    {
        $this->app->tag([
            SingleChoice::class, MultiChoice::class, TrueFalse::class, ShortAnswer::class, Numerical::class, Essay::class,
        ], QuestionType::class);
        $this->app->tag(QuestionTab::class, ProvidesCourseTabs::class);
        $this->app->tag(QuestionFiles::class, GrantsFileAccess::class);
    }

    public function boot(): void
    {
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->job(new RunDeleteOldImports)->daily()->onOneServer();
        });
    }
}
