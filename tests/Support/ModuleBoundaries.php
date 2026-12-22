<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * The rules for how one module may use another.
 */
final class ModuleBoundaries
{
    /**
     * The parts of a module that other modules may use. Everything else is private to the module.
     */
    private const array PUBLIC_NAMESPACES = ['Contracts', 'Data', 'Enums', 'Events'];

    /**
     * @param  list<string>  $dependencies
     * @return list<string> what is wrong with the code, empty when nothing is
     */
    public static function violations(string $module, array $dependencies, string $code): array
    {
        preg_match_all('/(?<!\w)(?<!\w\\\\)(?<!\w\\\\\\\\)Modules\\\\+(\w+)(?:\\\\+(\w+))?/', $code, $matches, PREG_SET_ORDER);

        $violations = [];

        foreach ($matches as $match) {
            $used = $match[1];
            $part = $match[2] ?? '';

            if ($used === $module) {
                continue;
            }

            if (! in_array($used, $dependencies, true)) {
                $violations[] = "{$module} uses {$used}, which is not in its module.json dependencies";
            } elseif (! in_array($part, self::PUBLIC_NAMESPACES, true)) {
                $violations[] = "{$module} uses {$used}\\{$part}, which is private to {$used}";
            }
        }

        return array_values(array_unique($violations));
    }

    /**
     * @param  array<string, list<string>>  $modules
     * @return list<string> the modules that depend on themselves through others, or on a module that doesn't exist
     */
    public static function unresolvable(array $modules): array
    {
        do {
            $before = count($modules);
            $modules = array_filter($modules, fn (array $dependencies): bool => $dependencies !== []);
            $modules = array_map(
                fn (array $dependencies): array => array_values(array_intersect($dependencies, array_keys($modules))),
                $modules,
            );
        } while (count($modules) < $before);

        return array_keys($modules);
    }
}
