<?php

declare(strict_types=1);

namespace Modules\Grades\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Modules\Grades\Actions\VerifyHistory;
use RuntimeException;

#[Signature('grades:verify-history')]
#[Description('Check that nobody changed the grade history in the database')]
final class VerifyHistoryCommand extends Command
{
    public function handle(VerifyHistory $verify): int
    {
        $day = $verify->handle();

        if ($day === null) {
            $this->info('The grade history is unchanged.');

            return self::SUCCESS;
        }

        report(new RuntimeException("The grade history of {$day} was changed after it was sealed."));
        $this->error("The grade history of {$day} was changed after it was sealed.");

        return self::FAILURE;
    }
}
