<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use Modules\Questions\Enums\TextFormat;

/**
 * A text as it stands in the file, before it is turned into clean HTML.
 */
final readonly class SourceText
{
    /**
     * @param  array<string, string>  $files  base64 contents, keyed by the path that @@PLUGINFILE@@ addresses use
     */
    public function __construct(
        public string $text,
        public TextFormat $format = TextFormat::Html,
        public array $files = [],
    ) {}
}
