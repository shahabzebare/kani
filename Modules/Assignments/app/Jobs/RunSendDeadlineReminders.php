<?php

declare(strict_types=1);

namespace Modules\Assignments\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\UniqueFor;
use Modules\Assignments\Actions\SendDeadlineReminders;

#[UniqueFor(3600)]
final class RunSendDeadlineReminders implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function handle(SendDeadlineReminders $action): void
    {
        $action->handle();
    }
}
