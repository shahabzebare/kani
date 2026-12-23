<?php

declare(strict_types=1);

namespace Modules\Questions\Services;

use Illuminate\Container\Attributes\Tag;
use Modules\Questions\Contracts\UsesQuestions;
use Modules\Questions\Data\QuestionUseData;

/**
 * Asks every module that gives questions to students.
 */
final readonly class QuestionUses
{
    /**
     * @param  iterable<UsesQuestions>  $users
     */
    public function __construct(#[Tag(UsesQuestions::class)] private iterable $users) {}

    /**
     * @param  list<int>  $questionIds
     * @return array<int, list<QuestionUseData>> keyed by question id, with an entry for every id
     */
    public function of(array $questionIds): array
    {
        $uses = array_fill_keys($questionIds, []);

        foreach ($this->users as $user) {
            foreach ($user->uses($questionIds) as $questionId => $found) {
                $uses[$questionId] = [...$uses[$questionId] ?? [], ...$found];
            }
        }

        return $uses;
    }

    public function drawsFrom(int $categoryId): bool
    {
        foreach ($this->users as $user) {
            if ($user->drawsFrom($categoryId)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<int>  $versionIds
     */
    public function shows(array $versionIds, int $userId): bool
    {
        foreach ($this->users as $user) {
            if ($user->shows($versionIds, $userId)) {
                return true;
            }
        }

        return false;
    }
}
