<?php

declare(strict_types=1);

namespace Modules\Courses\Data;

use Spatie\LaravelData\Data;

final class GroupPeopleData extends Data
{
    /**
     * @param  list<int>  $memberIds  ids of memberships of the course
     */
    public function __construct(public readonly array $memberIds) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['memberIds' => ['required', 'array', 'min:1', 'max:2000'], 'memberIds.*' => ['integer']];
    }
}
