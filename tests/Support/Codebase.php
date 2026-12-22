<?php

declare(strict_types=1);

namespace Tests\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SplFileInfo;

/**
 * Reads the source tree for the architecture tests.
 */
final class Codebase
{
    /**
     * @return array<string, list<string>> module name => names of the modules it may use
     */
    public static function modules(): array
    {
        $modules = [];

        foreach (glob(self::root().'/Modules/*/module.json') ?: [] as $file) {
            $manifest = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            $modules[$manifest['name']] = $manifest['dependencies'] ?? [];
        }

        return $modules;
    }

    /**
     * @return array<string, string> path relative to the project => contents
     */
    public static function phpFiles(string ...$directories): array
    {
        $files = [];

        foreach ($directories as $directory) {
            foreach (glob(self::root().'/'.$directory, GLOB_ONLYDIR) ?: [] as $path) {
                $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));

                foreach ($iterator as $file) {
                    if ($file instanceof SplFileInfo && $file->getExtension() === 'php') {
                        $files[mb_substr($file->getPathname(), mb_strlen(self::root()) + 1)] = (string) file_get_contents($file->getPathname());
                    }
                }
            }
        }

        ksort($files);

        return $files;
    }

    /**
     * Every class, interface and enum the application itself defines.
     *
     * @return list<ReflectionClass<object>>
     */
    public static function classes(): array
    {
        $classes = [];

        foreach (array_keys(self::phpFiles('app', 'Modules/*/app')) as $path) {
            /** @var class-string $class */
            $class = str_replace(['Modules/', '/app/', 'app/', '/', '.php'], ['Modules\\', '\\', 'App\\', '\\', ''], $path);
            $classes[] = new ReflectionClass($class);
        }

        return $classes;
    }

    private static function root(): string
    {
        return dirname(__DIR__, 2);
    }
}
