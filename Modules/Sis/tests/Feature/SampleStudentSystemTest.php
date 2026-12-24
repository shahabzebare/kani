<?php

declare(strict_types=1);

use Modules\Courses\Models\Course;
use Modules\Sis\Connectors\SampleStudentSystem;
use Modules\Sis\Models\SisConnection;
use Modules\Sis\Providers\SisServiceProvider;
use Modules\Sis\Services\StudentSystems;
use Modules\Users\Models\User;
use Tests\Support\Campus;
use Tests\Support\Sync;

it('is only offered when it is turned on', function (): void {
    expect(resolve(StudentSystems::class)->names())->toBe([]);
});

it('syncs an invented university completely', function (): void {
    config(['sis.sample_students' => 60]);
    new SisServiceProvider(app())->register();
    Campus::university();
    SisConnection::factory()->createOne(['driver' => new SampleStudentSystem()->key(), 'active_term_codes' => ['2026-1']]);

    expect(resolve(StudentSystems::class)->names())->toBe(['sample' => 'Sample student system'])
        ->and(Sync::run()->counts)->toEqual([
            'org_unit' => ['created' => 25],
            'term' => ['created' => 1],
            'user' => ['created' => 63],
            'course' => ['created' => 8],
            'membership' => ['created' => 308],
        ])
        ->and(User::query()->count())->toBe(63)
        ->and(Course::query()->count())->toBe(8)
        ->and(Sync::run()->counts)->toBe([]);
});
