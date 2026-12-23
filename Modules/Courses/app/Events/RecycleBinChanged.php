<?php

declare(strict_types=1);

namespace Modules\Courses\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Items of a course went to its recycle bin or came back. CourseContents::findMany() says which ones are there now.
 */
final readonly class RecycleBinChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $courseId) {}
}
