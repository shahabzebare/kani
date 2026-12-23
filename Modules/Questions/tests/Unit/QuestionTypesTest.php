<?php

declare(strict_types=1);

use Modules\Questions\Enums\QuestionKind;
use Modules\Questions\Services\QuestionTypes;

it('says which type has no class', function (): void {
    new QuestionTypes([])->of(QuestionKind::Essay);
})->throws(RuntimeException::class, 'essay');
