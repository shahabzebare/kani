<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Data;
use Tests\Support\Codebase;

/**
 * @param  Closure(ReflectionClass<object>): bool  $isViolation
 * @return list<string>
 */
function classesWhere(Closure $isViolation): array
{
    return array_values(array_map(
        fn (ReflectionClass $class): string => $class->getName(),
        array_filter(Codebase::classes(), $isViolation),
    ));
}

function isIn(ReflectionClass $class, string $namespace): bool
{
    return preg_match('/^Modules\\\\\w+\\\\'.$namespace.'\\\\/', $class->getName()) === 1;
}

arch()->preset()->php();
arch()->preset()->security();

arch('strict code')
    ->expect(['App', 'Modules'])
    ->toUseStrictTypes()
    ->toUseStrictEquality();

it('has only final classes', function (): void {
    expect(classesWhere(fn (ReflectionClass $class): bool => ! $class->isInterface() && ! $class->isFinal()))->toBe([]);
});

it('never inherits from its own classes', function (): void {
    expect(classesWhere(fn (ReflectionClass $class): bool => $class->getParentClass() !== false
        && preg_match('/^(App|Modules)\\\\/', $class->getParentClass()->getName()) === 1))->toBe([]);
});

it('keeps no state between requests in static properties', function (): void {
    $files = array_filter(
        Codebase::phpFiles('app', 'Modules/*/app'),
        fn (string $code): bool => preg_match('/^\s*(?:(?:public|protected|private)(?:\(set\))?\s+)*static\s+(?!fn\b|function\b)[\w\\\\?|]*\s*\$/m', $code) === 1,
    );

    expect(array_keys($files))->toBe([]);
});

it('has actions with one public handle method', function (): void {
    expect(classesWhere(function (ReflectionClass $class): bool {
        if (! isIn($class, 'Actions')) {
            return false;
        }

        $methods = array_map(fn (ReflectionMethod $method): string => $method->getName(), $class->getMethods(ReflectionMethod::IS_PUBLIC));

        return ! $class->isReadOnly() || array_values(array_diff($methods, ['__construct'])) !== ['handle'];
    }))->toBe([]);
});

it('gives every model its own query builder', function (): void {
    expect(classesWhere(fn (ReflectionClass $class): bool => $class->isSubclassOf(Model::class)
        && $class->getAttributes(UseEloquentBuilder::class) === []))->toBe([]);
});

it('keeps each kind of class in its own namespace', function (string $parent, string $namespace): void {
    expect(classesWhere(fn (ReflectionClass $class): bool => $class->isSubclassOf($parent) && ! isIn($class, $namespace)))->toBe([]);
})->with([
    [Model::class, 'Models'],
    [Builder::class, 'Queries'],
    [Data::class, 'Data'],
]);

it('exposes only interfaces as contracts', function (): void {
    expect(classesWhere(fn (ReflectionClass $class): bool => isIn($class, 'Contracts') && ! $class->isInterface()))->toBe([]);
});

it('has no model observers', function (): void {
    $files = array_filter(
        Codebase::phpFiles('app', 'Modules/*/app'),
        fn (string $code): bool => preg_match('/ObservedBy|::observe\(/', $code) === 1,
    );

    expect(array_keys($files))->toBe([]);
});
