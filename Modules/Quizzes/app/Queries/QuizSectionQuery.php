<?php

declare(strict_types=1);

namespace Modules\Quizzes\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Quizzes\Models\QuizSection;

/**
 * @extends Builder<QuizSection>
 */
final class QuizSectionQuery extends Builder {}
