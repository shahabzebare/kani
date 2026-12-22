<?php

declare(strict_types=1);

use Tests\Support\Codebase;

it('stores every point in time with a time zone', function (): void {
    $files = array_filter(
        Codebase::phpFiles('database/migrations', 'Modules/*/database/migrations'),
        fn (string $code): bool => preg_match('/->(timestamps|nullableTimestamps|timestamp|dateTime|softDeletes|softDeletesDatetime)\(/', $code) === 1,
    );

    expect(array_keys($files))->toBe([]);
});

it('gives every migration a unique name', function (): void {
    $names = array_map(basename(...), array_keys(Codebase::phpFiles('database/migrations', 'Modules/*/database/migrations')));

    expect(array_diff_assoc($names, array_unique($names)))->toBe([]);
});
