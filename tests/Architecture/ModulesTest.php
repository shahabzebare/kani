<?php

declare(strict_types=1);

use Tests\Support\Codebase;
use Tests\Support\ModuleBoundaries;

it("keeps modules out of each other's internals", function (): void {
    $violations = [];

    foreach (Codebase::modules() as $module => $dependencies) {
        $files = Codebase::phpFiles("Modules/{$module}/app", "Modules/{$module}/config", "Modules/{$module}/database", "Modules/{$module}/routes");

        foreach ($files as $path => $code) {
            foreach (ModuleBoundaries::violations($module, $dependencies, $code) as $violation) {
                $violations[] = "{$path}: {$violation}";
            }
        }
    }

    expect($violations)->toBe([]);
});

it('declares only dependencies that exist', function (): void {
    $modules = Codebase::modules();

    foreach ($modules as $dependencies) {
        expect(array_diff($dependencies, array_keys($modules)))->toBe([]);
    }
});

it('has no circular module dependencies', function (): void {
    expect(ModuleBoundaries::unresolvable(Codebase::modules()))->toBe([]);
});

it('only reads in read models', function (): void {
    $files = array_filter(
        Codebase::phpFiles('Modules/*/app/ReadModels'),
        fn (string $code): bool => preg_match('/(->|::)(insert|update|upsert|delete|truncate|increment|decrement|statement|unprepared|affectingStatement)\w*\(/i', $code) === 1,
    );

    expect(array_keys($files))->toBe([]);
});

it('recognises a boundary violation', function (string $code, array $violations): void {
    expect(ModuleBoundaries::violations('Courses', ['Users'], $code))->toBe($violations);
})->with([
    'own internals' => ['use Modules\Courses\Models\Course;', []],
    'public part of a dependency' => ['use Modules\Users\Contracts\UserDirectory;', []],
    'private part of a dependency' => ['use Modules\Users\Models\User;', ['Courses uses Users\Models, which is private to Users']],
    'undeclared dependency' => ['new \Modules\Grades\Data\GradeData;', ['Courses uses Grades, which is not in its module.json dependencies']],
    'class name in a string' => ['"Modules\\\\Users\\\\Models\\\\User"', ['Courses uses Users\Models, which is private to Users']],
    'namespace of the modules package' => ['use Nwidart\Modules\Facades\Module;', []],
    'grouped import' => ['use Modules\Users\{Models\User};', ['Courses uses Users\, which is private to Users']],
]);

it('recognises circular dependencies', function (): void {
    expect(ModuleBoundaries::unresolvable(['A' => ['B'], 'B' => ['C'], 'C' => ['B'], 'D' => []]))->toBe(['A', 'B', 'C']);
});
