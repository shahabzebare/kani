<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(LazilyRefreshDatabase::class)
    ->beforeEach(function (): void {
        Process::preventStrayProcesses();

        $this->withoutVite();
        $this->freezeSecond();
    })
    ->in('../Modules/*/tests/Feature', '../Modules/*/tests/Unit', 'Feature');

pest()->extend(TestCase::class)->in('Architecture');
