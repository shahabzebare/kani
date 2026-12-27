<?php

declare(strict_types=1);

namespace Modules\Courses\Services;

use Modules\Core\Contracts\SearchText;

/**
 * The content of courses.search_text. Every Action that changes a code or a title saves it again.
 */
final readonly class CourseSearchText
{
    public function __construct(private SearchText $text) {}

    public function from(string $code, string $title, ?string $altTitle): string
    {
        // People also type CS301 for CS-301.
        $joinedCode = (string) preg_replace('/[^\p{L}\p{N}]/u', '', $code);

        return $this->text->fold(implode(' ', [$code, $title, $altTitle, $joinedCode === $code ? '' : $joinedCode]));
    }
}
