<?php

declare(strict_types=1);

namespace Modules\Questions\Actions;

use Modules\Questions\Models\Category;
use Modules\Questions\Models\Question;

final readonly class MoveQuestions
{
    /**
     * @param  list<int>  $questionIds
     */
    public function handle(array $questionIds, Category $to): void
    {
        Question::query()->whereKey($questionIds)->where('bank_id', $to->bank_id)->update(['category_id' => $to->id]);
    }
}
