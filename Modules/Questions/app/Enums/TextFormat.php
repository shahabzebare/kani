<?php

declare(strict_types=1);

namespace Modules\Questions\Enums;

/**
 * How a text in a Moodle file is written. Moodle XML and GIFT have their own names for these.
 */
enum TextFormat
{
    case Html;
    /** HTML in which a line break is a line break. */
    case Lines;
    case Plain;
    case Markdown;

    public static function named(string $name, self $default): self
    {
        return match ($name) {
            'html' => self::Html,
            'moodle_auto_format', 'moodle' => self::Lines,
            'plain_text', 'plain', 'wiki_like' => self::Plain,
            'markdown' => self::Markdown,
            default => $default,
        };
    }
}
