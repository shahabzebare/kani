<?php

declare(strict_types=1);

namespace Modules\Assignments\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Assignments\Models\Assignment;

/**
 * @extends Builder<Assignment>
 */
final class AssignmentQuery extends Builder {}
