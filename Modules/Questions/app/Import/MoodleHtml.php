<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Illuminate\Support\Str;
use Modules\Questions\Enums\ImportNote;
use Modules\Questions\Enums\TextFormat;

/**
 * Turns the texts of Moodle into the simpler HTML that Kani keeps.
 *
 * The cleaner that every text goes through afterwards throws away elements it doesn't know together with their words.
 * Moodle's editor wraps words in <span> and <div> all the time, so they are unwrapped here first, and whatever can't
 * be kept gets a note.
 */
final readonly class MoodleHtml
{
    private const string FILE = '@@PLUGINFILE@@/';

    /** These stay as they are. */
    private const array KEPT = [
        'p', 'h2', 'h3', 'h4', 'blockquote', 'li', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'code', 'pre',
        'ul', 'ol', 'table', 'thead', 'tbody', 'tr', 'th', 'td',
    ];

    private const array RENAMED = ['h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4', 'del' => 's', 'strike' => 's', 'ins' => 'u', 'tt' => 'code', 'tfoot' => 'tbody'];

    /** Without blocks inside they become a paragraph, and with some they only go away. */
    private const array WRAPPERS = ['div', 'section', 'article', 'center', 'header', 'footer', 'main', 'address', 'figure', 'figcaption', 'dl', 'dt', 'dd', 'fieldset', 'form', 'details', 'summary', 'caption'];

    private const array INVISIBLE = ['script', 'style', 'noscript', 'template', 'title', 'meta', 'link', 'base', 'head', 'colgroup'];

    private const array MEDIA = ['iframe', 'video', 'audio', 'object', 'embed'];

    private const array DIRECTED = ['p', 'h2', 'h3', 'h4', 'blockquote', 'li'];

    private const string BLOCKS = 'p, div, h1, h2, h3, h4, h5, h6, ul, ol, table, pre, blockquote, hr, section, article';

    public function convert(SourceText $source, StagedImages $images, Notes $notes): string
    {
        $html = match ($source->format) {
            TextFormat::Html => $source->text,
            TextFormat::Lines => $this->paragraphs((string) preg_replace('~<(?!/?[a-z][a-z0-9]*(?:\s[^<>]*)?/?>|!--)~i', '&lt;', $source->text)),
            TextFormat::Plain => $this->paragraphs(e($source->text)),
            TextFormat::Markdown => Str::markdown($source->text),
        };

        if (mb_trim($html) === '') {
            return '';
        }

        $body = HTMLDocument::createEmpty()->createElement('body');
        $body->innerHTML = $html;

        if (preg_match('/\\\\\(|\\\\\[|\$\$/', $body->textContent ?? '') === 1 || $body->querySelector('math') instanceof Element) {
            $notes->add(ImportNote::Formula);
        }

        foreach (iterator_to_array($body->querySelectorAll('*')) as $element) {
            // What was inside something that is gone already.
            if ($body->contains($element)) {
                $this->simplify($element, $source, $images, $notes);
            }
        }

        return $body->innerHTML;
    }

    private function simplify(Element $element, SourceText $source, StagedImages $images, Notes $notes): void
    {
        $name = mb_strtolower($element->localName);

        if (in_array($name, self::INVISIBLE, true)) {
            $element->remove();
        } elseif ($name === 'img') {
            $this->image($element, $source, $images, $notes);
        } elseif (in_array($name, self::MEDIA, true)) {
            $notes->add(ImportNote::MediaLeftOut);
            $address = $element->getAttribute('src') ?? $element->getAttribute('data') ?? $element->querySelector('source')?->getAttribute('src') ?? '';
            $element->replaceWith(...$this->link($element, $address));
        } elseif ($name === 'a') {
            $this->anchor($element, $notes);
        } elseif (isset(self::RENAMED[$name])) {
            $this->rename($element, self::RENAMED[$name]);
        } elseif (in_array($name, self::KEPT, true)) {
            $this->passDirection($element, $name);
        } elseif (in_array($name, self::WRAPPERS, true) && ! $element->querySelector(self::BLOCKS) instanceof Element && ! $this->isInParagraph($element)) {
            $this->rename($element, 'p');
        } else {
            $this->passDirection($element, $name);
            $element->replaceWith(...$this->nodes($element));
        }
    }

    /**
     * An image from the file is kept. One on another site stays there, and the text gets a link to it.
     */
    private function image(Element $image, SourceText $source, StagedImages $images, Notes $notes): void
    {
        $address = $image->getAttribute('src') ?? '';
        $url = null;

        if (str_starts_with($address, self::FILE)) {
            $name = (string) normalizer_normalize(rawurldecode(explode('?', mb_substr($address, mb_strlen(self::FILE)))[0]));

            if (isset($source->files[$name])) {
                $url = $images->keep(basename($name), $source->files[$name], $notes);
            } else {
                $notes->add(ImportNote::ImageMissing, ['name' => $name]);
            }
        } elseif (preg_match('~^data:image/[\w.+-]+;base64,~', $address, $start) === 1) {
            $url = $images->keep('image', mb_substr($address, mb_strlen($start[0])), $notes);
        } elseif (preg_match('~^https?://~i', $address) === 1) {
            $notes->add(ImportNote::ImageElsewhere, ['address' => Str::limit($address, 200)]);
            $image->replaceWith(...$this->link($image, $address));

            return;
        } else {
            $notes->add(ImportNote::ImageMissing, ['name' => Str::limit($address, 200)]);
        }

        if ($url === null) {
            $image->remove();
        } else {
            $image->setAttribute('src', $url);
        }
    }

    private function anchor(Element $anchor, Notes $notes): void
    {
        $address = $anchor->getAttribute('href') ?? '';

        if (str_starts_with($address, '@@PLUGINFILE@@')) {
            $notes->add(ImportNote::FileLeftOut, ['name' => basename(rawurldecode($address))]);
            $anchor->replaceWith(...$this->nodes($anchor));
        }
    }

    /**
     * Only an address that a browser opens as a page is worth a link.
     *
     * @return list<Node>
     */
    private function link(Element $element, string $address): array
    {
        $link = $element->ownerDocument?->createElement('a');

        if (! $link instanceof Element || preg_match('~^(?:https?:)?//~i', $address) !== 1) {
            return [];
        }

        $address = str_starts_with($address, '//') ? "https:{$address}" : $address;
        $link->setAttribute('href', $address);
        $link->textContent = $address;

        return [$link];
    }

    private function rename(Element $element, string $name): void
    {
        $new = $element->ownerDocument?->createElement($name);

        if ($new instanceof Element) {
            $new->append(...$this->nodes($element));

            if ($element->hasAttribute('dir')) {
                $new->setAttribute('dir', $element->getAttribute('dir') ?? '');
            }

            $element->replaceWith($new);
        }
    }

    /**
     * Only blocks of text keep a direction. Others hand it to what is inside them.
     */
    private function passDirection(Element $element, string $name): void
    {
        $direction = $element->getAttribute('dir');

        if ($direction === null || in_array($name, self::DIRECTED, true)) {
            return;
        }

        foreach ($element->childNodes as $child) {
            if ($child instanceof Element && ! $child->hasAttribute('dir')) {
                $child->setAttribute('dir', $direction);
            }
        }
    }

    private function isInParagraph(Element $element): bool
    {
        return $element->closest('p, h1, h2, h3, h4, h5, h6, pre') instanceof Element;
    }

    /**
     * @return list<Node>
     */
    private function nodes(Element $element): array
    {
        return array_values(iterator_to_array($element->childNodes));
    }

    private function paragraphs(string $text): string
    {
        if (preg_match('~<(?:p|div|table|ul|ol|h[1-6]|pre|blockquote)\b~i', $text) === 1) {
            return $text;
        }

        $parts = array_filter((array) preg_split('/\n\s*\n/', mb_trim($text)), fn (mixed $part): bool => is_string($part) && $part !== '');

        return implode('', array_map(fn (string $part): string => '<p>'.nl2br(mb_trim($part)).'</p>', $parts));
    }
}
