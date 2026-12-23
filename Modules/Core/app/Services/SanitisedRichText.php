<?php

declare(strict_types=1);

namespace Modules\Core\Services;

use Modules\Core\Contracts\RichText;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

final readonly class SanitisedRichText implements RichText
{
    /** Longer than any text a form accepts. The sanitiser would cut the rest off without a word. */
    private const int MAX_LENGTH = 1_000_000;

    private const string IMAGE_SOURCE = '~<img [^>]*?src="/files/([0-9a-f-]{36})"~';

    private const array ELEMENTS = [
        'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'code', 'pre',
        'ul', 'table', 'thead', 'tbody', 'tr',
    ];

    /** Kurdish, Arabic and English mix in one text, so a block may have its own direction. */
    private const array BLOCKS = ['p', 'h2', 'h3', 'h4', 'blockquote', 'li'];

    public function clean(?string $html, bool $images = false): ?string
    {
        $clean = mb_trim(new HtmlSanitizer($this->config($images))->sanitize($html ?? ''));

        // The sanitiser drops the address of an image from another site and leaves the empty image behind.
        $clean = (string) preg_replace_callback(
            '~<img [^>]*>~',
            fn (array $image): string => preg_match(self::IMAGE_SOURCE, $image[0]) === 1 ? $image[0] : '',
            $clean,
        );

        $isEmpty = mb_trim(html_entity_decode(strip_tags($clean))) === '' && ! str_contains($clean, '<img ');

        return $isEmpty ? null : $clean;
    }

    public function imageIds(?string $html): array
    {
        preg_match_all(self::IMAGE_SOURCE, $html ?? '', $matches);

        return array_values(array_unique($matches[1]));
    }

    private function config(bool $images): HtmlSanitizerConfig
    {
        $config = new HtmlSanitizerConfig()
            ->withMaxInputLength(self::MAX_LENGTH)
            ->allowElement('a', ['href'])
            ->allowElement('ol', ['start'])
            ->allowElement('th', ['colspan', 'rowspan'])
            ->allowElement('td', ['colspan', 'rowspan'])
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->forceAttribute('a', 'rel', 'noopener noreferrer');

        foreach (self::ELEMENTS as $element) {
            $config = $config->allowElement($element);
        }

        foreach (self::BLOCKS as $element) {
            $config = $config->allowElement($element, ['dir']);
        }

        return $images
            ? $config->allowElement('img', ['src', 'alt'])->allowRelativeMedias()->allowMediaHosts([])
            : $config;
    }
}
