<?php

declare(strict_types=1);

namespace Modules\Communication\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\RichText;

/**
 * Checks what someone wrote in the editor and makes the two forms that are stored.
 */
final readonly class WrittenText
{
    private const int MAX_CHARACTERS = 20_000;

    private const int EXCERPT = 200;

    public function __construct(private RichText $richText) {}

    /**
     * @return array{body_html: string, body_text: string} for the columns of the same names
     *
     * @throws ValidationException
     */
    public function read(string $body): array
    {
        $html = $this->richText->clean($body) ?? throw ValidationException::withMessages(['body' => __('communication.write_something')]);
        $text = $this->plain($html);

        throw_if(mb_strlen($text) > self::MAX_CHARACTERS, ValidationException::withMessages([
            'body' => __('communication.too_long', ['max' => (string) self::MAX_CHARACTERS]),
        ]));

        return ['body_html' => $html, 'body_text' => $text];
    }

    /**
     * The first words, for a list or a quote.
     */
    public function excerpt(string $text): string
    {
        return Str::limit($text, self::EXCERPT, '…', preserveWords: true);
    }

    private function plain(string $html): string
    {
        // Words in two paragraphs, list items or table cells are never one word.
        $spaced = (string) preg_replace('~<br ?/?>|</(p|h[2-4]|li|blockquote|t[dh]|pre)>|<hr ?/?>~', ' $0', $html);

        return Str::squish(html_entity_decode(strip_tags($spaced), ENT_QUOTES | ENT_HTML5));
    }
}
