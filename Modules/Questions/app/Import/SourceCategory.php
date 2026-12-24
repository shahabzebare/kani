<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

/**
 * A category in a file. The questions after it belong to it.
 */
final readonly class SourceCategory
{
    /**
     * @param  list<string>  $path  names from the top down; empty for the category the teacher chose
     */
    public function __construct(
        public array $path,
        public ?SourceText $description = null,
        public ?string $idNumber = null,
    ) {}

    /**
     * Reads "$course$/top/Default for PHYS101/Chapter 1". What only Moodle needs is left out: here "Chapter 1" stays.
     * Two slashes are one slash inside a name.
     */
    public static function at(string $path, ?SourceText $description = null, ?string $idNumber = null): self
    {
        $names = array_map(
            fn (string $name): string => mb_substr(SourceName::clean(str_replace("\0", '/', $name)), 0, 255),
            explode('/', str_replace('//', "\0", $path)),
        );

        if (preg_match('/^\$[a-z]+\$$/', $names[0]) === 1) {
            array_shift($names);
        }

        if (($names[0] ?? null) === 'top') {
            array_shift($names);
        }

        if (str_starts_with($names[0] ?? '', 'Default for ')) {
            array_shift($names);
        }

        return new self(array_values(array_filter($names, fn (string $name): bool => $name !== '')), $description, $idNumber);
    }
}
