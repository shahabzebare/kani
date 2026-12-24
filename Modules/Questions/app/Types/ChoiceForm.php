<?php

declare(strict_types=1);

namespace Modules\Questions\Types;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\RichText;
use Modules\Questions\Data\ChoiceData;

/**
 * What the forms of single and multiple choice have in common.
 */
final readonly class ChoiceForm
{
    public const int MOST = 20;

    public function __construct(private RichText $richText) {}

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'choices' => ['required', 'array', 'list', 'min:2', 'max:'.self::MOST],
            'choices.*.id' => ['nullable', 'string', 'regex:/^[a-z0-9]{8}$/', 'distinct'],
            'choices.*.text' => ['required', 'string', 'max:20000'],
            'choices.*.fraction' => ['required', 'numeric', 'between:-1,1'],
            'choices.*.feedback' => ['nullable', 'string', 'max:20000'],
            'shuffle' => ['boolean'],
        ];
    }

    /**
     * Cleans the texts and gives new choices an id.
     *
     * @param  list<ChoiceData>  $choices
     * @return list<ChoiceData>
     */
    public function clean(array $choices): array
    {
        return array_map(fn (ChoiceData $choice, int $index): ChoiceData => new ChoiceData(
            id: $choice->id === '' ? Str::lower(Str::random(8)) : $choice->id,
            text: $this->richText->clean($choice->text, images: true)
                ?? throw ValidationException::withMessages(["content.choices.{$index}.text" => __('questions.choice_empty')]),
            fraction: round($choice->fraction, 7),
            feedback: $this->richText->clean($choice->feedback, images: true),
        ), $choices, array_keys($choices));
    }

    /**
     * @param  list<ChoiceData>  $choices
     * @return list<string>
     */
    public function texts(array $choices): array
    {
        $texts = [];

        foreach ($choices as $choice) {
            $texts[] = $choice->text;
            $texts[] = $choice->feedback ?? '';
        }

        return $texts;
    }
}
