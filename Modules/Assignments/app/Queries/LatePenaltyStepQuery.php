<?php

declare(strict_types=1);

namespace Modules\Assignments\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Assignments\Models\LatePenaltyStep;

/**
 * @extends Builder<LatePenaltyStep>
 */
final class LatePenaltyStepQuery extends Builder {}
