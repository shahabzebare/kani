<?php

declare(strict_types=1);

namespace Modules\Questions\Import;

use Generator;
use Modules\Questions\Enums\ImportFailure;

/**
 * Reads a GIFT file: plain text with an empty line between two questions.
 */
final readonly class GiftFile
{
    /** Text only. A larger file is something else. */
    private const int MOST_BYTES = 5 * 1024 * 1024;

    public function __construct(private GiftQuestion $question) {}

    /**
     * @param  string  $path  a file in UTF-8
     * @return Generator<int, SourceCategory|SourceQuestion>
     *
     * @throws UnreadableFile
     */
    public function read(string $path): Generator
    {
        throw_if(filesize($path) > self::MOST_BYTES, UnreadableFile::class, ImportFailure::TooBig, '5 MB');

        $text = (string) normalizer_normalize((string) file_get_contents($path));
        $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", $text));
        $block = [];
        $comments = '';

        // One more empty line ends the last question.
        foreach ([...$lines, ''] as $index => $line) {
            $trimmed = mb_trim($line);
            $isCategory = str_starts_with($trimmed, '$CATEGORY:');

            if (str_starts_with($trimmed, '//')) {
                $comments .= $trimmed."\n";

                continue;
            }

            if ($block !== [] && ($trimmed === '' || $isCategory)) {
                yield $this->question->read(implode("\n", $block), array_key_first($block), $comments);

                $block = [];
                $comments = '';
            }

            if ($isCategory) {
                yield SourceCategory::at(mb_trim(mb_substr($trimmed, 10)));
            } elseif ($trimmed !== '') {
                $block[$index + 1] = $line;
            }
        }
    }
}
