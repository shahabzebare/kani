<?php

declare(strict_types=1);

namespace Modules\Quizzes\Data;

use Spatie\LaravelData\Data;

/**
 * What the attempt page sends while a student works, and once more at the end.
 */
final class SaveData extends Data
{
    /**
     * @param  array<int, mixed>  $answers  keyed by position; null clears an answer
     * @param  array<int, bool>  $flags  keyed by position
     */
    public function __construct(
        /** Goes up with every request, also when one is sent again. */
        public readonly int $seq,
        /** The last request that the server confirmed. */
        public readonly int $base = 0,
        /** Whether this is everything the page has. */
        public readonly bool $full = false,
        public readonly int $page = 1,
        public readonly array $answers = [],
        public readonly array $flags = [],
        /** The page moved on in a quiz that shows one page after the other. */
        public readonly bool $wantsQuestions = false,
        /** The clock ran out, and nobody pressed the button. */
        public readonly bool $isTimer = false,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'seq' => ['required', 'integer', 'min:0'],
            'base' => ['integer', 'min:0'],
            'page' => ['integer', 'between:1,1000'],
            'answers' => ['array', 'max:500'],
            'flags' => ['array', 'max:500'],
            'flags.*' => ['boolean'],
        ];
    }
}
