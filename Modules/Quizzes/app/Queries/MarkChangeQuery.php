<?php

declare(strict_types=1);

namespace Modules\Quizzes\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Quizzes\Models\MarkChange;

/**
 * @extends Builder<MarkChange>
 */
final class MarkChangeQuery extends Builder {}
