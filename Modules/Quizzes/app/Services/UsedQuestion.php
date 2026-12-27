<?php

declare(strict_types=1);

namespace Modules\Quizzes\Services;

use Modules\Questions\Data\QuestionHistoryData;

/**
 * A question of a quiz that students have met.
 */
final readonly class UsedQuestion
{
    /**
     * @param  list<int>  $versionIds  what students got
     * @param  list<int>  $slotIds  its fixed places, none when it was only drawn
     */
    public function __construct(
        public QuestionHistoryData $history,
        public array $versionIds,
        public array $slotIds,
        public ?int $number,
        public int $answers,
    ) {}
}
