<?php

declare(strict_types=1);

namespace Modules\Courses\Queries;

use Illuminate\Database\Eloquent\Builder;
use Modules\Courses\Enums\MemberSource;
use Modules\Courses\Models\CourseMemberSource;

/**
 * @extends Builder<CourseMemberSource>
 */
final class CourseMemberSourceQuery extends Builder
{
    public function fromStudentSystem(): self
    {
        return $this->where('source', MemberSource::Sis);
    }

    public function ofMember(int $memberId): self
    {
        return $this->where('course_member_id', $memberId);
    }
}
