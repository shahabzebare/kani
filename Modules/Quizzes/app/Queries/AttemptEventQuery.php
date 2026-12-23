<?php

declare(strict_types=1);

namespace Modules\Quizzes\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Quizzes\Models\AttemptEvent;

/**
 * @extends Builder<AttemptEvent>
 */
final class AttemptEventQuery extends Builder {}
