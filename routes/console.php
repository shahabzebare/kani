<?php

declare(strict_types=1);

use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Schedule;

// "composer dev" works every named queue, not only the default one.
DevCommands::artisan('horizon', 'queue');

Schedule::command('horizon:snapshot')->everyFiveMinutes()->onOneServer();
Schedule::command('queue:prune-batches')->daily()->onOneServer();
