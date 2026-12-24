<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Modules\Questions\Models\Question;
use Modules\Questions\Models\Tag;
use Modules\Questions\Services\QuestionBanks;

final readonly class TagQuestion
{
    public function __construct(private QuestionBanks $banks) {}

    /**
     * Makes these the tags of a question. "Hard" and "hard " are the same tag.
     *
     * @param  list<string>  $names
     */
    public function handle(Question $question, array $names): void
    {
        $byKey = [];

        foreach ($names as $name) {
            $byKey[$this->banks->key($name)] ??= mb_trim($name);
        }

        unset($byKey['']);

        Tag::query()->insertOrIgnore(array_map(
            fn (string $key, string $name): array => ['bank_id' => $question->bank_id, 'name' => $name, 'name_key' => $key],
            array_map(strval(...), array_keys($byKey)),
            $byKey,
        ));

        $question->tags()->sync(Tag::query()->inBank($question->bank_id)->whereIn('name_key', array_keys($byKey))->pluck('id'));
    }
}
