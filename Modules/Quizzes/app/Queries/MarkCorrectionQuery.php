<?php

declare(strict_types=1);

namespace Modules\Quizzes\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Quizzes\Models\MarkCorrection;

/**
 * @extends Builder<MarkCorrection>
 */
final class MarkCorrectionQuery extends Builder {}
