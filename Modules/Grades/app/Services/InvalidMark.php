<?php

declare(strict_types=1);

namespace Modules\Grades\Services;

use RuntimeException;

/**
 * A typed mark that can't be saved. The message is for the teacher.
 */
final class InvalidMark extends RuntimeException {}
