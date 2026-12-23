<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Illuminate\Container\Attributes\Tag;
use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Types\QuestionType;
use RuntimeException;

/**
 * Finds the rules of a question type.
 */
final readonly class QuestionTypes
{
    /**
     * @param  iterable<QuestionType>  $types
     */
    public function __construct(#[Tag(QuestionType::class)] private iterable $types) {}

    public function of(QuestionKind $kind): QuestionType
    {
        foreach ($this->types as $type) {
            if ($type->kind() === $kind) {
                return $type;
            }
        }

        throw new RuntimeException("No class handles questions of the type {$kind->value}.");
    }
}
