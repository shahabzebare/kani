<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use DOMElement;

/**
 * One element of a Moodle XML file.
 */
final readonly class XmlElement
{
    public function __construct(private DOMElement $element) {}

    public function attribute(string $name): string
    {
        return $this->element->getAttribute($name);
    }

    public function line(): int
    {
        return $this->element->getLineNo();
    }

    public function child(string $name): ?self
    {
        return $this->children($name)[0] ?? null;
    }

    /**
     * @return list<self>
     */
    public function children(string $name): array
    {
        $children = [];

        foreach ($this->element->childNodes as $node) {
            if ($node instanceof DOMElement && $node->nodeName === $name) {
                $children[] = new self($node);
            }
        }

        return $children;
    }

    public function text(): string
    {
        return (string) normalizer_normalize($this->element->textContent);
    }

    /**
     * The text as it stands in the file, for contents that aren't words and can be large.
     */
    public function raw(): string
    {
        return $this->element->textContent;
    }

    /**
     * The trimmed text of a child, or null when there is none or it is empty.
     */
    public function value(string $name): ?string
    {
        $value = mb_trim($this->child($name)?->text() ?? '');

        return $value === '' ? null : $value;
    }

    /**
     * Moodle writes both 1 and true.
     */
    public function flag(string $name, bool $default): bool
    {
        $value = $this->value($name);

        return $value === null ? $default : in_array(mb_strtolower($value), ['1', 'true'], true);
    }

    public function number(string $name): int
    {
        return (int) $this->value($name);
    }
}
