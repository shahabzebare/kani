<?php

declare(strict_types=1);

namespace Tests\Support;

use Modules\Sis\Actions\StartSync;
use Modules\Sis\Contracts\StudentSystem;
use Modules\Sis\Enums\SyncTrigger;
use Modules\Sis\Models\SisConnection;
use Modules\Sis\Models\SyncRun;

/**
 * Runs whole syncs against a FakeStudentSystem.
 */
final class Sync
{
    /**
     * @param  array<string, mixed>  $connection
     */
    public static function connect(array $connection = []): FakeStudentSystem
    {
        Campus::university();
        $fake = self::install();
        SisConnection::factory()->createOne($connection);

        return $fake;
    }

    /**
     * Makes the connector available without connecting to it.
     */
    public static function install(): FakeStudentSystem
    {
        $fake = new FakeStudentSystem;
        app()->instance(FakeStudentSystem::class, $fake);
        app()->tag(FakeStudentSystem::class, StudentSystem::class);

        return $fake;
    }

    public static function run(): SyncRun
    {
        resolve(StartSync::class)->handle(SyncTrigger::Schedule);

        return SyncRun::query()->newestFirst()->firstOrFail();
    }
}
