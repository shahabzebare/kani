<?php

declare(strict_types=1);

namespace Modules\Questions\Data;

use Modules\Questions\Enums\AnswerResult;
use Spatie\LaravelData\Data;

final class MarkedAnswerData extends Data
{
    /**
     * @param  list<string>  $feedback  cleaned HTML for this answer
     */
    public function __construct(
        public readonly AnswerResult $result,
        /** The part of the mark that was earned, from -1 to 1. Null while a person has to read the answer. */
        public readonly ?float $fraction,
        public readonly array $feedback = [],
    ) {}

    /**
     * @param  list<string|null>  $feedback
     */
    public static function of(float $fraction, array $feedback = []): self
    {
        $fraction = round($fraction, 7);

        return new self(match (true) {
            $fraction > 0.999999 => AnswerResult::Correct,
            $fraction < 0.000001 => AnswerResult::Incorrect,
            default => AnswerResult::Partial,
        }, $fraction, array_values(array_filter($feedback)));
    }

    public static function notAnswered(): self
    {
        return new self(AnswerResult::NotAnswered, 0.0);
    }
}
