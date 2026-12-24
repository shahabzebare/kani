<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Modules\Core\Contracts\RichText;
use Modules\Files\Contracts\FileLibrary;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Enums\TextMatching;
use Modules\Questions\Models\Question;

/**
 * Tells whether two questions are the same for a teacher: the same type, words, pictures, answers and mark. Names, tags
 * and formatting don't count.
 */
final readonly class QuestionFingerprint
{
    private const int CHUNK = 500;

    public function __construct(
        private AnswerText $text,
        private RichText $richText,
        private FileLibrary $files,
    ) {}

    /**
     * @param  array<array-key, mixed>  $content
     * @param  array<string, string>  $hashes  of the contents of the images, by file id
     */
    public function of(QuestionKind $kind, string $text, array $content, float $mark, array $hashes): string
    {
        return hash('sha256', json_encode([
            $kind->value,
            $this->plain($text, $hashes),
            Arr::sortRecursive($this->canonical($content, $hashes)),
            sprintf('%.3F', $mark),
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * The questions of a bank that aren't retired.
     *
     * @return array<string, int> question id by fingerprint
     */
    public function ofBank(int $bankId): array
    {
        $found = [];

        Question::query()->where('bank_id', $bankId)->where('is_hidden', false)->with('latest')->chunkById(self::CHUNK, function (Collection $questions) use (&$found): void {
            $found += array_flip($this->ofQuestions(array_values($questions->all())));
        });

        return $found;
    }

    /**
     * By the newest version of each.
     *
     * @param  list<Question>  $questions
     * @return array<int, string> fingerprint by question id
     */
    public function ofQuestions(array $questions): array
    {
        $texts = implode('', array_map(fn (Question $question): string => $question->latest->text.implode('', array_filter(Arr::flatten($question->latest->content), is_string(...))), $questions));
        $hashes = $this->files->hashes($this->richText->imageIds($texts));
        $found = [];

        foreach ($questions as $question) {
            $found[$question->id] = $this->of($question->type, $question->latest->text, $question->latest->content, $question->latest->default_mark, $hashes);
        }

        return $found;
    }

    /**
     * Ids of choices differ in every copy, and PostgreSQL gives 1.0 back as 1.
     *
     * @param  array<array-key, mixed>  $content
     * @param  array<string, string>  $hashes  see of()
     * @return array<array-key, mixed>
     */
    private function canonical(array $content, array $hashes): array
    {
        unset($content['id']);

        return array_map(fn (mixed $value): mixed => match (true) {
            is_array($value) => $this->canonical($value, $hashes),
            is_string($value) => $this->plain($value, $hashes),
            is_int($value), is_float($value) => sprintf('%.7F', $value),
            default => $value,
        }, $content);
    }

    /**
     * @param  array<string, string>  $hashes
     */
    private function plain(string $html, array $hashes): string
    {
        $html = (string) preg_replace_callback('~<img [^>]*?src="/files/([0-9a-f-]{36})"[^>]*>~', fn (array $image): string => ' ['.($hashes[$image[1]] ?? '').'] ', $html);
        $words = html_entity_decode(strip_tags(str_replace('<', ' <', $html)));

        return $this->text->normalise($words, TextMatching::Standard, caseSensitive: true);
    }
}
