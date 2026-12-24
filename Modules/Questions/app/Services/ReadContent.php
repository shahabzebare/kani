<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Illuminate\Support\Facades\Validator;
use Modules\Questions\Enums\QuestionKind;

/**
 * Checks the part of the question form that depends on the type.
 */
final readonly class ReadContent
{
    public function __construct(private QuestionTypes $types) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array<array-key, mixed> as it is stored
     */
    public function read(QuestionKind $kind, array $input): array
    {
        $type = $this->types->of($kind);
        $rules = [];

        foreach ($type->rules() as $field => $checks) {
            $rules["content.{$field}"] = $checks;
        }

        $valid = Validator::make(['content' => $input], $rules, attributes: [
            'content.choices.*.text' => __('questions.field.choice'),
            'content.choices.*.fraction' => __('questions.field.share'),
            'content.answers.*.text' => __('questions.field.answer'),
            'content.answers.*.value' => __('questions.field.number'),
            'content.answers.*.tolerance' => __('questions.field.tolerance'),
            'content.answers.*.fraction' => __('questions.field.share'),
            'content.units.*.unit' => __('questions.field.unit'),
            'content.units.*.multiplier' => __('questions.field.multiplier'),
            'content.minWords' => __('questions.field.min_words'),
            'content.maxWords' => __('questions.field.max_words'),
        ])->validate();

        return $type->content(is_array($valid['content'] ?? null) ? $valid['content'] : []);
    }
}
